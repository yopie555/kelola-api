<?php

namespace Tests\Feature\Web;

use App\Enums\ItemStatus;
use App\Enums\RoleName;
use App\Jobs\SendPushNotificationJob;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->withoutVite();
    }

    public function test_admin_can_login_and_access_all_admin_pages(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('secret123'),
        ]);

        $this->get('/login')->assertOk()->assertSee('Masuk ke Panel Admin');

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin');
        $this->get(route('admin.items.index'))->assertOk()->assertSee('Manajemen Data Utama');
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Manajemen Pengguna');
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Manajemen Kategori');
        $this->get(route('admin.media.index'))->assertOk()->assertSee('Manajemen Media');
        $this->get(route('admin.notifications.index'))->assertOk()->assertSee('Manajemen Notifikasi');
        $this->get(route('admin.sync.index'))->assertOk()->assertSee('Aktivitas & Sinkronisasi');
    }

    public function test_non_admin_user_cannot_login_or_access_web_admin(): void
    {
        $user = User::factory()->regularUser()->create([
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }

    public function test_admin_can_manage_items_categories_users_media_and_notifications_from_web(): void
    {
        Storage::fake('public');
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->regularUser()->create();
        $category = Category::factory()->create(['name' => 'Elektronik']);

        $this->actingAs($admin);

        // Create item with attachment
        $this->post(route('admin.items.store'), [
            'name' => 'Laptop Kerja Web',
            'code' => 'WEB-001',
            'category_id' => $category->id,
            'quantity' => 12,
            'min_stock' => 5,
            'unit' => 'unit',
            'status' => ItemStatus::Active->value,
            'location' => 'Gudang Lt. 2',
            'attachment' => UploadedFile::fake()->image('laptop.jpg'),
        ])->assertRedirect(route('admin.items.index'));

        $this->assertDatabaseHas('items', ['code' => 'WEB-001', 'name' => 'Laptop Kerja Web']);
        $item = Item::where('code', 'WEB-001')->firstOrFail();
        $this->assertCount(1, $item->media);

        // Toggle user status
        $this->patch(route('admin.users.toggle-status', $staff))
            ->assertRedirect(route('admin.users.index'));
        $this->assertFalse($staff->fresh()->is_active);

        $this->patch(route('admin.users.toggle-status', $staff))
            ->assertRedirect(route('admin.users.index'));
        $this->assertTrue($staff->fresh()->is_active);

        // Create category
        $this->post(route('admin.categories.store'), [
            'name' => 'Jaringan',
            'description' => 'Router dan switch',
            'is_active' => 1,
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Jaringan']);

        // Upload standalone media
        $this->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('admin.media.index'));
        $this->assertDatabaseHas('media', ['original_name' => 'dokumen.pdf']);

        // Send notification
        $this->post(route('admin.notifications.store'), [
            'target_mode' => 'broadcast',
            'title' => 'Info Web Admin',
            'body' => 'Pesan uji dari Web Admin Blade.',
        ])->assertRedirect(route('admin.notifications.index'));

        Queue::assertPushed(SendPushNotificationJob::class);

        // Create user
        $this->post(route('admin.users.store'), [
            'name' => 'User Baru Web',
            'email' => 'baruweb@kelola.test',
            'password' => 'password123',
            'role' => RoleName::User->value,
            'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['email' => 'baruweb@kelola.test']);
    }
}

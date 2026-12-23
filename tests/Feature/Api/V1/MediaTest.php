<?php

namespace Tests\Feature\Api\V1;

use App\Models\Item;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_view_and_delete_media_attached_to_own_item(): void
    {
        Storage::fake('public');

        $user = User::factory()->regularUser()->create();
        $item = Item::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->image('foto-barang.jpg', 400, 400);

        $uploadResponse = $this->postJson('/api/v1/media', [
            'file' => $file,
            'mediable_type' => 'item',
            'mediable_id' => $item->id,
            'collection' => 'gallery',
        ]);

        $uploadResponse->assertStatus(201)
            ->assertJsonPath('data.mediable_type', 'Item')
            ->assertJsonPath('data.mediable_id', $item->id)
            ->assertJsonPath('data.collection', 'gallery');

        $path = $uploadResponse->json('data.path');
        $mediaId = $uploadResponse->json('data.id');

        Storage::disk('public')->assertExists($path);

        $this->getJson("/api/v1/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.original_name', 'foto-barang.jpg');

        $this->deleteJson("/api/v1/media/{$mediaId}")
            ->assertOk();

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }

    public function test_user_can_list_media_with_storage_summary_and_filters(): void
    {
        $user = User::factory()->regularUser()->create();
        $item = Item::factory()->create(['user_id' => $user->id]);

        Media::factory()->create([
            'user_id' => $user->id,
            'mediable_type' => Item::class,
            'mediable_id' => $item->id,
            'original_name' => 'berita-acara.pdf',
            'size' => 1500,
        ]);
        Media::factory()->create([
            'user_id' => $user->id,
            'original_name' => 'foto-gudang.jpg',
            'size' => 2500,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/media?q=berita')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'berita-acara.pdf')
            ->assertJsonPath('summary.total_files', 2)
            ->assertJsonPath('summary.total_size_bytes', 4000);
    }

    public function test_upload_validates_disallowed_mime_and_unauthorized_target(): void
    {
        Storage::fake('public');

        $owner = User::factory()->regularUser()->create();
        $otherUser = User::factory()->regularUser()->create();
        $item = Item::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($otherUser);

        $this->postJson('/api/v1/media', [
            'file' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['file']);

        $this->postJson('/api/v1/media', [
            'file' => UploadedFile::fake()->image('photo.png'),
            'mediable_type' => 'item',
            'mediable_id' => $item->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['mediable_id']);
    }

    public function test_regular_users_only_see_own_media_while_admin_sees_all(): void
    {
        $owner = User::factory()->regularUser()->create();
        $otherUser = User::factory()->regularUser()->create();
        $admin = User::factory()->admin()->create();

        $ownerMedia = Media::factory()->create([
            'user_id' => $owner->id,
            'original_name' => 'milik-mahasiswa-1.jpg',
            'size' => 1200,
        ]);
        Media::factory()->create([
            'user_id' => $otherUser->id,
            'original_name' => 'milik-mahasiswa-2.jpg',
            'size' => 3400,
        ]);

        Sanctum::actingAs($otherUser);
        $this->getJson('/api/v1/media')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'milik-mahasiswa-2.jpg')
            ->assertJsonPath('summary.total_files', 1)
            ->assertJsonPath('summary.total_size_bytes', 3400);

        $this->getJson("/api/v1/media?user_id={$owner->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.original_name', 'milik-mahasiswa-2.jpg');

        $this->getJson("/api/v1/media/{$ownerMedia->id}")->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/media')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('summary.total_files', 2)
            ->assertJsonPath('summary.total_size_bytes', 4600);

        $this->getJson("/api/v1/media/{$ownerMedia->id}")->assertOk();
    }
}

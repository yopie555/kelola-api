<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ItemStatus;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SyncAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_can_pull_incremental_changes_including_deletions(): void
    {
        $user = User::factory()->regularUser()->create();
        $category = Category::factory()->create();

        $oldItem = Item::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'updated_at' => now()->subHours(2),
        ]);

        $cursor = now()->subHour()->toIso8601String();

        $newItem = Item::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'name' => 'Item Baru dari Web',
        ]);

        $deletedItem = Item::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
        ]);
        $deletedItem->delete();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/sync?updated_after='.urlencode($cursor));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'sync_timestamp',
                    'changes' => [
                        'items' => ['upserted', 'deleted_ids', 'has_more'],
                        'categories' => ['upserted', 'deleted_ids', 'has_more'],
                    ],
                ],
            ]);

        $upsertedIds = collect($response->json('data.changes.items.upserted'))->pluck('id')->all();
        $deletedIds = $response->json('data.changes.items.deleted_ids');

        $this->assertContains($newItem->id, $upsertedIds);
        $this->assertNotContains($oldItem->id, $upsertedIds);
        $this->assertContains($deletedItem->id, $deletedIds);
    }

    public function test_mobile_can_push_changes_and_detect_conflicts(): void
    {
        $user = User::factory()->regularUser()->create();
        $item = Item::factory()->create([
            'user_id' => $user->id,
            'name' => 'Versi Server',
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/sync', [
            'items' => [
                [
                    'client_id' => 'local-1',
                    'action' => 'create',
                    'payload' => [
                        'name' => 'Item Baru Mobile',
                        'quantity' => 5,
                        'status' => ItemStatus::Active->value,
                    ],
                ],
                [
                    'client_id' => 'local-2',
                    'action' => 'update',
                    'id' => $item->id,
                    'client_updated_at' => now()->subMinutes(10)->toIso8601String(),
                    'payload' => [
                        'name' => 'Versi Lama Mobile',
                    ],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'data.applied')
            ->assertJsonCount(1, 'data.conflicts')
            ->assertJsonPath('data.applied.0.client_id', 'local-1')
            ->assertJsonPath('data.conflicts.0.id', $item->id);

        $this->assertDatabaseHas('items', ['name' => 'Item Baru Mobile']);
        $this->assertDatabaseHas('items', ['id' => $item->id, 'name' => 'Versi Server']);
    }

    public function test_dashboard_returns_aggregated_summary(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        Item::factory()->count(2)->create([
            'user_id' => $admin->id,
            'category_id' => $category->id,
            'status' => ItemStatus::Active,
        ]);
        AppNotification::factory()->create([
            'user_id' => $admin->id,
            'read_at' => null,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.total_items', 2)
            ->assertJsonPath('data.summary.total_categories', 1)
            ->assertJsonPath('data.summary.unread_notifications', 1)
            ->assertJsonPath('data.summary.total_users', 1)
            ->assertJsonCount(7, 'data.activity_chart_7_days');
    }

    public function test_sync_and_item_mutations_record_sync_logs_and_activities(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->regularUser()->create();

        Sanctum::actingAs($user);

        $this->withHeader('X-Client-Source', 'mobile')
            ->postJson('/api/v1/items', [
                'name' => 'Item dari Mobile',
                'quantity' => 4,
            ])
            ->assertStatus(201);

        $this->withHeader('X-Client-Source', 'mobile')
            ->getJson('/api/v1/sync')
            ->assertOk();

        $this->getJson('/api/v1/sync/logs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.direction', 'pull')
            ->assertJsonPath('summary.success_24h', 1);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/activities?source=mobile')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_sync_pull_and_dashboard_are_scoped_per_user_except_admin(): void
    {
        $studentA = User::factory()->regularUser()->create();
        $studentB = User::factory()->regularUser()->create();
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $itemA = Item::factory()->create([
            'user_id' => $studentA->id,
            'category_id' => $category->id,
            'name' => 'Barang Mahasiswa A',
        ]);
        $itemB = Item::factory()->create([
            'user_id' => $studentB->id,
            'category_id' => $category->id,
            'name' => 'Barang Mahasiswa B',
        ]);

        Sanctum::actingAs($studentA);
        $syncA = $this->getJson('/api/v1/sync')->assertOk();
        $pulledIdsA = collect($syncA->json('data.changes.items.upserted'))->pluck('id')->all();
        $this->assertSame([$itemA->id], $pulledIdsA);
        $this->assertCount(1, $syncA->json('data.changes.categories.upserted'));

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.total_items', 1)
            ->assertJsonCount(1, 'data.recent_items')
            ->assertJsonPath('data.recent_items.0.id', $itemA->id);

        Sanctum::actingAs($admin);
        $syncAdmin = $this->getJson('/api/v1/sync')->assertOk();
        $pulledIdsAdmin = collect($syncAdmin->json('data.changes.items.upserted'))->pluck('id')->all();
        $this->assertContains($itemA->id, $pulledIdsAdmin);
        $this->assertContains($itemB->id, $pulledIdsAdmin);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.total_items', 2);
    }
}

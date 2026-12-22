<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemAndCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_mutate_categories_while_users_can_read(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->regularUser()->create();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/categories', ['name' => 'Aset'])->assertStatus(403);

        Sanctum::actingAs($admin);
        $created = $this->postJson('/api/v1/categories', [
            'name' => 'Aset Tetap',
            'description' => 'Inventaris jangka panjang',
        ])->assertStatus(201);

        $categoryId = $created->json('data.id');

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'aset-tetap');

        Sanctum::actingAs($admin);
        $this->putJson("/api/v1/categories/{$categoryId}", [
            'name' => 'Aset Kantor',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Aset Kantor');

        $this->deleteJson("/api/v1/categories/{$categoryId}")->assertOk();
        $this->assertSoftDeleted('categories', ['id' => $categoryId]);
    }

    public function test_authenticated_users_can_crud_own_items_with_filtering_and_policy(): void
    {
        $owner = User::factory()->regularUser()->create();
        $otherUser = User::factory()->regularUser()->create();
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create(['name' => 'Elektronik']);

        Sanctum::actingAs($owner);

        $createResponse = $this->postJson('/api/v1/items', [
            'category_id' => $category->id,
            'code' => 'INV-1001',
            'name' => 'Monitor 27 Inch',
            'status' => ItemStatus::Active->value,
            'quantity' => 10,
            'unit' => 'unit',
            'price' => 3200000,
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.code', 'INV-1001')
            ->assertJsonPath('data.category.id', $category->id);

        $itemId = $createResponse->json('data.id');

        Item::factory()->create([
            'user_id' => $otherUser->id,
            'name' => 'Meja Kerja',
            'status' => ItemStatus::Draft,
        ]);

        $this->getJson('/api/v1/items?q=Monitor&status=active')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);

        // Another non-admin user cannot update or delete owner's item
        Sanctum::actingAs($otherUser);
        $this->putJson("/api/v1/items/{$itemId}", ['name' => 'Bajakan'])->assertStatus(403);
        $this->deleteJson("/api/v1/items/{$itemId}")->assertStatus(403);

        // Owner can update
        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/items/{$itemId}", ['quantity' => 12])
            ->assertOk()
            ->assertJsonPath('data.quantity', 12);

        // Admin can delete any item
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/items/{$itemId}")->assertOk();
        $this->assertSoftDeleted('items', ['id' => $itemId]);
    }
}

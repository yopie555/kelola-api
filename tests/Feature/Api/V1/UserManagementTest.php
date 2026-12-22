<?php

namespace Tests\Feature\Api\V1;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_non_admin_cannot_access_user_management_or_roles(): void
    {
        $user = User::factory()->regularUser()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/users')->assertStatus(403);
        $this->postJson('/api/v1/users', [])->assertStatus(403);
        $this->getJson('/api/v1/roles')->assertStatus(403);
    }

    public function test_admin_can_list_roles_and_manage_users(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/roles')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $createResponse = $this->postJson('/api/v1/users', [
            'name' => 'Operator Gudang',
            'email' => 'operator@kelola.test',
            'password' => 'password123',
            'phone' => '081111111111',
            'roles' => [RoleName::User->value],
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.email', 'operator@kelola.test')
            ->assertJsonPath('data.roles.0.name', 'user');

        $createdId = $createResponse->json('data.id');
        $createdUser = User::findOrFail($createdId);
        $createdUser->createToken('mobile-token');

        $this->getJson('/api/v1/users?q=Operator')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->putJson("/api/v1/users/{$createdId}", [
            'name' => 'Operator Utama',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Deactivating a user revokes their active tokens
        $this->assertSame(0, $createdUser->tokens()->count());

        $this->deleteJson("/api/v1/users/{$createdId}")
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $createdId]);
    }

    public function test_admin_cannot_deactivate_or_delete_self(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/users/{$admin->id}", [
            'is_active' => false,
        ])->assertStatus(422);

        $this->deleteJson("/api/v1/users/{$admin->id}")
            ->assertStatus(403);
    }
}

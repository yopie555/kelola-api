<?php

namespace Tests\Feature\Api\V1;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_rejects_duplicate_email(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mahasiswa Uji',
            'email' => 'mahasiswa@kelola.test',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'Expo Android',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'mahasiswa@kelola.test')
            ->assertJsonPath('data.user.roles.0.name', 'user');

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'mahasiswa@kelola.test');

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Duplikat',
            'email' => 'mahasiswa@kelola.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_and_fetch_profile(): void
    {
        $user = User::factory()->regularUser()->create([
            'password' => Hash::make('secret123'),
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
            'device_name' => 'Expo Android',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonMissingPath('data.user.password');

        $token = $loginResponse->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.roles.0.name', 'user');
    }

    public function test_login_fails_with_invalid_credentials_or_inactive_account(): void
    {
        $user = User::factory()->regularUser()->create([
            'password' => Hash::make('secret123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJsonPath('success', false);

        $inactiveUser = User::factory()->inactive()->regularUser()->create([
            'password' => Hash::make('secret123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $inactiveUser->email,
            'password' => 'secret123',
        ])->assertStatus(403)->assertJsonPath('success', false);
    }

    public function test_protected_endpoint_rejects_unauthenticated_request(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_user_can_update_profile_and_password_and_logout(): void
    {
        $user = User::factory()->regularUser()->create([
            'password' => Hash::make('oldpassword'),
        ]);

        $tokenOne = $user->createToken('device-1')->plainTextToken;
        $tokenTwo = $user->createToken('device-2')->plainTextToken;

        $this->withToken($tokenOne)
            ->putJson('/api/v1/auth/profile', [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'phone' => '081234567899',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.phone', '081234567899');

        $this->withToken($tokenOne)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'oldpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
                'revoke_other_tokens' => true,
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($tokenOne)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertNotSame($tokenOne, $tokenTwo);
    }

    public function test_user_can_revoke_active_tokens(): void
    {
        $user = User::factory()->regularUser()->create();
        $tokenOne = $user->createToken('device-1')->plainTextToken;
        $user->createToken('device-2');

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($tokenOne)
            ->deleteJson('/api/v1/auth/tokens?except_current=1')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($tokenOne)
            ->deleteJson('/api/v1/auth/tokens')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_me_includes_device_tokens_count_and_user_can_reset_password(): void
    {
        $user = User::factory()->regularUser()->create([
            'password' => Hash::make('oldpassword123'),
        ]);
        DeviceToken::factory()->create(['user_id' => $user->id]);

        $token = $user->createToken('mobile')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('meta.device_tokens_count', 1);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $resetToken = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'resetpassword123',
            'password_confirmation' => 'resetpassword123',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('resetpassword123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}

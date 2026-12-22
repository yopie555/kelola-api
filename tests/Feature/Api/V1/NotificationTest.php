<?php

namespace Tests\Feature\Api\V1;

use App\Enums\DevicePlatform;
use App\Enums\FcmStatus;
use App\Jobs\SendPushNotificationJob;
use App\Models\AppNotification;
use App\Models\DeviceToken;
use App\Models\User;
use App\Services\Firebase\FirebaseMessagingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_delete_device_token(): void
    {
        $user = User::factory()->regularUser()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/device-tokens', [
            'token' => 'fcm_token_device_abc',
            'platform' => DevicePlatform::Android->value,
            'device_name' => 'Pixel 8',
            'app_version' => '1.0.0',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.platform', 'android');

        $tokenId = $response->json('data.id');

        // Re-registering same token updates it cleanly without duplicates
        $this->postJson('/api/v1/device-tokens', [
            'token' => 'fcm_token_device_abc',
            'platform' => DevicePlatform::Android->value,
            'app_version' => '1.0.1',
        ])->assertOk()
            ->assertJsonPath('data.app_version', '1.0.1');

        $this->assertDatabaseCount('device_tokens', 1);

        $this->deleteJson("/api/v1/device-tokens/{$tokenId}")
            ->assertOk();

        $this->assertDatabaseCount('device_tokens', 0);
    }

    public function test_admin_can_queue_notifications_and_user_can_list_and_mark_read(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $user = User::factory()->regularUser()->create();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/admin/notifications', [
            'title' => 'Unauthorized',
            'body' => 'Should fail',
            'broadcast' => true,
        ])->assertStatus(403);

        Sanctum::actingAs($admin);
        $sendResponse = $this->postJson('/api/v1/admin/notifications', [
            'title' => 'Stok Menipis',
            'body' => 'Mohon cek item gudang.',
            'data' => ['screen' => 'items'],
            'user_ids' => [$user->id],
        ]);

        $sendResponse->assertStatus(202)
            ->assertJsonPath('data.queued_count', 1);

        Queue::assertPushed(SendPushNotificationJob::class, 1);

        Sanctum::actingAs($user);
        $listResponse = $this->getJson('/api/v1/notifications');
        $listResponse->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.title', 'Stok Menipis');

        $notificationId = $listResponse->json('data.0.id');

        $this->postJson("/api/v1/notifications/{$notificationId}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->getJson('/api/v1/notifications?unread_only=1')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('unread_count', 0);
    }

    public function test_fcm_job_sends_multicast_and_cleans_up_invalid_tokens(): void
    {
        $user = User::factory()->regularUser()->create();
        $validToken = DeviceToken::factory()->create([
            'user_id' => $user->id,
            'token' => 'valid_fcm_token_1',
        ]);
        $staleToken = DeviceToken::factory()->create([
            'user_id' => $user->id,
            'token' => 'stale_fcm_token_2',
        ]);

        $notification = AppNotification::factory()->create([
            'user_id' => $user->id,
            'fcm_status' => FcmStatus::Pending,
            'sent_count' => 0,
            'failed_count' => 0,
            'sent_at' => null,
        ]);

        $report = MulticastSendReport::withItems([
            SendReport::success(MessageTarget::with(MessageTarget::TOKEN, $validToken->token), ['name' => 'msg-1']),
            SendReport::failure(MessageTarget::with(MessageTarget::TOKEN, $staleToken->token), new NotFound('Token not found')),
        ]);

        $messagingMock = Mockery::mock(Messaging::class);
        $messagingMock->shouldReceive('sendMulticast')
            ->once()
            ->andReturn($report);

        $service = new FirebaseMessagingService($messagingMock);
        (new SendPushNotificationJob($notification->id))->handle($service);

        $notification->refresh();
        $this->assertSame(FcmStatus::Partial, $notification->fcm_status);
        $this->assertSame(1, $notification->sent_count);
        $this->assertSame(1, $notification->failed_count);
        $this->assertNotNull($notification->sent_at);

        // Stale token was automatically deleted; valid token remains
        $this->assertDatabaseHas('device_tokens', ['id' => $validToken->id]);
        $this->assertDatabaseMissing('device_tokens', ['id' => $staleToken->id]);
    }

    public function test_user_can_mark_all_notifications_read_and_admin_can_list_batches(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create();
        $user = User::factory()->regularUser()->create();
        DeviceToken::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/admin/notifications', [
            'title' => 'Pengumuman Sistem',
            'body' => 'Cek pembaruan data terbaru.',
            'broadcast' => true,
        ])->assertStatus(202);

        $this->getJson('/api/v1/admin/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.target_label', 'Semua')
            ->assertJsonPath('summary.registered_devices_count', 1);

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/admin/notifications')->assertStatus(403);

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_count', 1);

        $this->getJson('/api/v1/notifications?unread_only=1')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }
}

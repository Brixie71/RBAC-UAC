<?php

namespace Tests\Feature\Models;

use App\Models\NotificationDelivery;
use App\Models\NotificationDeliveryRetry;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserNotificationPreference;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class NotificationModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_delivery_belongs_to_a_user_and_survives_permanent_user_deletion(): void
    {
        $user = User::factory()->create();

        $delivery = NotificationDelivery::factory()->create(['user_id' => $user->getKey()]);

        $this->assertTrue($delivery->user->is($user));

        $user->forceDelete();

        $stored = NotificationDelivery::query()->findOrFail($delivery->getKey());

        $this->assertNull($stored->user_id);
        $this->assertSame(NotificationDelivery::STATUS_DELIVERED, $stored->status);
    }

    public function test_notification_delivery_has_multiple_retries_in_attempt_order(): void
    {
        $delivery = NotificationDelivery::factory()->failed()->create();

        foreach ([1, 2, 3] as $attemptNumber) {
            NotificationDeliveryRetry::factory()->for($delivery, 'delivery')->create([
                'attempt_number' => $attemptNumber,
            ]);
        }

        $retries = $delivery->retries()->get();

        $this->assertCount(3, $retries);
        $this->assertSame([1, 2, 3], $retries->pluck('attempt_number')->all());
    }

    public function test_notification_delivery_effective_status_uses_latest_retry_without_changing_original(): void
    {
        $delivery = NotificationDelivery::factory()->failed()->create();

        NotificationDeliveryRetry::factory()->for($delivery, 'delivery')->create([
            'attempt_number' => 1,
            'status' => NotificationDeliveryRetry::STATUS_FAILED,
        ]);
        NotificationDeliveryRetry::factory()->for($delivery, 'delivery')->delivered()->create([
            'attempt_number' => 2,
        ]);

        $this->assertSame(NotificationDeliveryRetry::STATUS_DELIVERED, $delivery->effectiveStatus());
        $this->assertSame(
            NotificationDelivery::STATUS_FAILED,
            NotificationDelivery::query()->findOrFail($delivery->getKey())->status,
        );
    }

    public function test_notification_delivery_cannot_be_updated(): void
    {
        $delivery = NotificationDelivery::factory()->create();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Notification delivery records cannot be updated.');

        $delivery->status = NotificationDelivery::STATUS_FAILED;
        $delivery->save();
    }

    public function test_notification_delivery_cannot_be_deleted(): void
    {
        $delivery = NotificationDelivery::factory()->create();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Notification delivery records cannot be deleted.');

        $delivery->delete();
    }

    public function test_retry_attempt_numbers_cannot_be_duplicated_for_one_delivery(): void
    {
        $delivery = NotificationDelivery::factory()->failed()->create();

        NotificationDeliveryRetry::factory()->for($delivery, 'delivery')->create(['attempt_number' => 1]);

        $this->expectException(QueryException::class);

        NotificationDeliveryRetry::factory()->for($delivery, 'delivery')->create(['attempt_number' => 1]);
    }

    public function test_pending_retry_can_be_finalized_once(): void
    {
        $retry = NotificationDeliveryRetry::factory()->pending()->create();

        $retry->update([
            'status' => NotificationDeliveryRetry::STATUS_FAILED,
            'completed_at' => now(),
        ]);

        $this->assertSame(
            NotificationDeliveryRetry::STATUS_FAILED,
            NotificationDeliveryRetry::query()->findOrFail($retry->getKey())->status,
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Notification delivery retry records cannot be updated.');

        $retry->update(['status' => NotificationDeliveryRetry::STATUS_DELIVERED]);
    }

    public function test_finalized_retry_cannot_be_updated_or_deleted(): void
    {
        $retry = NotificationDeliveryRetry::factory()->create();

        try {
            $retry->update(['status' => NotificationDeliveryRetry::STATUS_DELIVERED]);
            $this->fail('Finalized retry must not be updated.');
        } catch (LogicException $exception) {
            $this->assertSame('Notification delivery retry records cannot be updated.', $exception->getMessage());
        }

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Notification delivery retry records cannot be deleted.');

        $retry->delete();
    }

    public function test_notification_preference_casts_booleans(): void
    {
        $user = User::factory()->create();

        $preference = UserNotificationPreference::query()->create([
            'user_id' => $user->getKey(),
            'system_announcements_enabled' => false,
        ]);

        $this->assertFalse($preference->fresh()->system_announcements_enabled);
        $this->assertTrue($preference->user->is($user));
    }

    public function test_user_notification_marks_as_read_once(): void
    {
        $notification = UserNotification::factory()->create();

        $this->assertTrue($notification->isUnread());

        $notification->markAsRead();
        $firstReadAt = $notification->fresh()->read_at;

        $this->travel(5)->minutes();
        $notification->fresh()->markAsRead();

        $this->assertNotNull($firstReadAt);
        $this->assertTrue($firstReadAt->equalTo($notification->fresh()->read_at));
    }
}

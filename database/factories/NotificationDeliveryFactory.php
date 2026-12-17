<?php

namespace Database\Factories;

use App\Models\NotificationDelivery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationDelivery>
 */
class NotificationDeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'recipient_email' => fake()->unique()->safeEmail(),
            'notification_type' => 'test_notification',
            'status' => NotificationDelivery::STATUS_DELIVERED,
            'suppression_reason' => null,
            'failure_code' => null,
            'failure_message' => null,
            'user_message' => null,
            'context' => null,
            'delivered_at' => now(),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => 'mail_transport_failed',
            'failure_message' => 'The mail transport rejected the message.',
            'user_message' => 'Your email could not be delivered. Please try again later.',
            'delivered_at' => null,
        ]);
    }

    public function suppressed(
        string $reason = NotificationDelivery::SUPPRESSION_REASON_PREFERENCE_DISABLED,
    ): static {
        return $this->state(fn (array $attributes): array => [
            'status' => NotificationDelivery::STATUS_SUPPRESSED,
            'suppression_reason' => $reason,
            'failure_code' => null,
            'failure_message' => null,
            'user_message' => null,
            'delivered_at' => null,
        ]);
    }
}

<?php

namespace App\Services\Notifications;

use App\Models\NotificationDelivery;
use App\Models\User;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Records notification delivery outcomes as one immutable original delivery
 * row per notification attempt.
 *
 * Recording never stores message bodies, passwords, tokens, or other secrets:
 * callers pass only the recipient snapshot and notification type, and
 * transport exceptions are converted into safe diagnostic classifications
 * instead of raw messages.
 */
class NotificationDeliveryRecorder
{
    /**
     * @param  array<string, mixed>|null  $context
     */
    public function recordSuccess(
        ?User $user,
        string $recipientEmail,
        string $notificationType,
        ?array $context = null,
    ): ?NotificationDelivery {
        return $this->persist(fn (): NotificationDelivery => NotificationDelivery::query()->create([
            'user_id' => $user?->getKey(),
            'recipient_email' => $recipientEmail,
            'notification_type' => $notificationType,
            'context' => $context,
            'status' => NotificationDelivery::STATUS_DELIVERED,
            'delivered_at' => now(),
        ]));
    }

    /**
     * @param  array<string, mixed>|null  $context
     */
    public function recordFailure(
        ?User $user,
        string $recipientEmail,
        string $notificationType,
        Throwable $exception,
        ?array $context = null,
    ): ?NotificationDelivery {
        $diagnostics = $this->diagnose($exception);

        return $this->persist(fn (): NotificationDelivery => NotificationDelivery::query()->create([
            'user_id' => $user?->getKey(),
            'recipient_email' => $recipientEmail,
            'notification_type' => $notificationType,
            'context' => $context,
            'status' => NotificationDelivery::STATUS_FAILED,
            'failure_code' => $diagnostics['failure_code'],
            'failure_message' => $diagnostics['failure_message'],
            'user_message' => $diagnostics['user_message'],
            'delivered_at' => null,
        ]));
    }

    /**
     * @param  array<string, mixed>|null  $context
     */
    public function recordSuppressed(
        ?User $user,
        string $recipientEmail,
        string $notificationType,
        string $reason = NotificationDelivery::SUPPRESSION_REASON_PREFERENCE_DISABLED,
        ?array $context = null,
    ): ?NotificationDelivery {
        return $this->persist(fn (): NotificationDelivery => NotificationDelivery::query()->create([
            'user_id' => $user?->getKey(),
            'recipient_email' => $recipientEmail,
            'notification_type' => $notificationType,
            'context' => $context,
            'status' => NotificationDelivery::STATUS_SUPPRESSED,
            'suppression_reason' => $reason,
            'delivered_at' => null,
        ]));
    }

    /**
     * @return array{failure_code: string, failure_message: string, user_message: string}
     */
    public function diagnose(Throwable $exception): array
    {
        $isTransportFailure = $exception instanceof TransportExceptionInterface;

        return [
            'failure_code' => $isTransportFailure ? 'mail_transport_failed' : 'delivery_failed',
            'failure_message' => $isTransportFailure
                ? sprintf('The mail transport failed while sending (%s).', $exception::class)
                : sprintf('Notification delivery failed (%s).', $exception::class),
            'user_message' => 'Your email could not be delivered. Please try again later.',
        ];
    }

    /**
     * @param  callable(): NotificationDelivery  $create
     */
    private function persist(callable $create): ?NotificationDelivery
    {
        try {
            return $create();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}

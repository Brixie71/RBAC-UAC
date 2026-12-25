<?php

namespace App\Services\Notifications;

use App\Mail\AccessChangedMailable;
use App\Mail\PasswordChangedMailable;
use App\Models\NotificationDelivery;
use Closure;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Rebuilds the send path for failed security notifications so an authorized
 * administrator can retry them under the manual retry policy.
 */
class SecurityNotificationRetryService
{
    public const RETRYABLE_TYPES = [
        AccountSecurityNotificationService::NOTIFICATION_TYPE_PASSWORD_CHANGED,
        AccountSecurityNotificationService::NOTIFICATION_TYPE_ACCESS_CHANGED,
    ];

    /**
     * @return Closure(): void|null
     */
    public function retryClosure(NotificationDelivery $delivery): ?Closure
    {
        $mailable = $this->mailableFor($delivery);

        if ($mailable === null) {
            return null;
        }

        return function () use ($delivery, $mailable): void {
            Mail::to((string) $delivery->recipient_email)->sendNow($mailable);
        };
    }

    private function mailableFor(NotificationDelivery $delivery): ?Mailable
    {
        return match ($delivery->notification_type) {
            AccountSecurityNotificationService::NOTIFICATION_TYPE_PASSWORD_CHANGED => new PasswordChangedMailable(
                accountEmail: (string) $delivery->recipient_email,
            ),
            AccountSecurityNotificationService::NOTIFICATION_TYPE_ACCESS_CHANGED => $this->accessChangedMailable($delivery),
            default => null,
        };
    }

    private function accessChangedMailable(NotificationDelivery $delivery): ?Mailable
    {
        $context = $delivery->context;

        if (! is_array($context)) {
            return null;
        }

        $previous = $context['previous_levels'] ?? null;
        $new = $context['new_levels'] ?? null;
        $roleName = $context['role_name'] ?? null;

        if (! is_array($previous) || ! is_array($new)) {
            return null;
        }

        return new AccessChangedMailable(
            previousLevelNames: array_map(static fn (mixed $name): string => (string) $name, $previous),
            newLevelNames: array_map(static fn (mixed $name): string => (string) $name, $new),
            roleName: is_string($roleName) ? $roleName : null,
        );
    }
}

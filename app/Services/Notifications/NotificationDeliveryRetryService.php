<?php

namespace App\Services\Notifications;

use App\Models\AuditLog;
use App\Models\NotificationDelivery;
use App\Models\NotificationDeliveryRetry;
use App\Models\User;
use App\Services\Authorization\Allow;
use App\Services\Authorization\PermissionResolver;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Manual retry workflow for failed notification deliveries.
 *
 * Retry policy: at most three manual retries per original delivery with a
 * five-minute cooldown between attempts; further retries require manual
 * intervention. Only failed deliveries are eligible, the original delivery
 * record is never modified, and every attempt is audited.
 */
class NotificationDeliveryRetryService
{
    public const MAX_MANUAL_RETRIES = 3;

    public const COOLDOWN_MINUTES = 5;

    public function __construct(
        private readonly PermissionResolver $permissions,
        private readonly NotificationDeliveryRecorder $recorder,
    ) {}

    /**
     * @param  Closure(NotificationDelivery): void  $attemptDelivery
     */
    public function retry(
        User $actor,
        NotificationDelivery $delivery,
        Closure $attemptDelivery,
    ): NotificationDeliveryRetry {
        $this->authorizeRetry($actor);

        $retry = $this->reserveAttempt($delivery);

        $status = NotificationDeliveryRetry::STATUS_DELIVERED;
        $diagnostics = null;

        try {
            $attemptDelivery($delivery);
        } catch (Throwable $exception) {
            $status = NotificationDeliveryRetry::STATUS_FAILED;
            $diagnostics = $this->recorder->diagnose($exception);
        }

        return $this->finalizeAttempt($actor, $delivery, $retry, $status, $diagnostics);
    }

    /**
     * Allow only actors holding the ADMIN bit on the notification delivery
     * table, or the global Administrator level (-1).
     */
    private function authorizeRetry(User $actor): void
    {
        if ($this->permissions->allows($actor, 'Notifications.php', Allow::ADMIN)) {
            return;
        }

        throw NotificationRetryException::unauthorized();
    }

    private function reserveAttempt(NotificationDelivery $delivery): NotificationDeliveryRetry
    {
        return DB::transaction(function () use ($delivery): NotificationDeliveryRetry {
            $locked = NotificationDelivery::query()
                ->whereKey($delivery->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                throw NotificationRetryException::deliveryNotFound();
            }

            if ($locked->status !== NotificationDelivery::STATUS_FAILED) {
                throw NotificationRetryException::deliveryIsNotFailed();
            }

            $retries = $locked->retries()
                ->orderByDesc('attempt_number')
                ->get();

            $latest = $retries->first();

            if ($latest !== null && $latest->status === NotificationDeliveryRetry::STATUS_DELIVERED) {
                throw NotificationRetryException::latestRetryAlreadyDelivered();
            }

            if ($retries->count() >= self::MAX_MANUAL_RETRIES) {
                throw NotificationRetryException::retryLimitReached(self::MAX_MANUAL_RETRIES);
            }

            if ($latest !== null) {
                $cooldownSeconds = self::COOLDOWN_MINUTES * 60;
                $elapsedSeconds = $latest->attempted_at->diffInSeconds(now(), true);

                if ($elapsedSeconds < $cooldownSeconds) {
                    throw NotificationRetryException::cooldownActive(
                        (int) ($cooldownSeconds - $elapsedSeconds),
                    );
                }
            }

            $attemptNumber = (int) $retries->max('attempt_number') + 1;

            try {
                return NotificationDeliveryRetry::query()->create([
                    'notification_delivery_id' => $locked->getKey(),
                    'attempt_number' => $attemptNumber,
                    'status' => NotificationDeliveryRetry::STATUS_PENDING,
                    'attempted_at' => now(),
                    'completed_at' => null,
                ]);
            } catch (QueryException $exception) {
                if ($this->isUniqueViolation($exception)) {
                    throw NotificationRetryException::attemptConflict();
                }

                throw $exception;
            }
        });
    }

    /**
     * @param  array{failure_code: string, failure_message: string, user_message: string}|null  $diagnostics
     */
    private function finalizeAttempt(
        User $actor,
        NotificationDelivery $delivery,
        NotificationDeliveryRetry $retry,
        string $status,
        ?array $diagnostics,
    ): NotificationDeliveryRetry {
        return DB::transaction(function () use (
            $actor,
            $delivery,
            $retry,
            $status,
            $diagnostics,
        ): NotificationDeliveryRetry {
            $retry->status = $status;
            $retry->completed_at = now();

            if ($diagnostics !== null) {
                $retry->failure_code = $diagnostics['failure_code'];
                $retry->failure_message = $diagnostics['failure_message'];
                $retry->user_message = $diagnostics['user_message'];
            }

            $retry->save();

            AuditLog::query()->create([
                'user_id' => $actor->getKey(),
                'action' => 'notification.retry',
                'subject_type' => NotificationDelivery::class,
                'subject_id' => $delivery->getKey(),
                'description' => 'Notification Retry',
                'old_values' => [],
                'new_values' => [
                    'notification_delivery_id' => $delivery->getKey(),
                    'notification_type' => $delivery->notification_type,
                    'attempt_number' => $retry->attempt_number,
                    'outcome' => $status,
                ],
            ]);

            return $retry;
        });
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? '';

        return is_string($sqlState) && str_starts_with($sqlState, '23');
    }
}

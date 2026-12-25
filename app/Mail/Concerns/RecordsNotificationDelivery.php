<?php

namespace App\Mail\Concerns;

use App\Models\InvitationLinkRequest;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\Notifications\NotificationDeliveryRecorder;
use Throwable;

/**
 * Records one immutable delivery outcome after the queued mailable runs.
 *
 * Success is recorded when the mailable sends, and failure is recorded from
 * the queue job's failed hook. Transport exceptions remain on the failed job,
 * while the delivery row receives only the recorder's sanitized diagnostics.
 */
trait RecordsNotificationDelivery
{
    public int $tries = 1;

    public ?int $deliveryUserId = null;

    public ?string $deliveryRecipientEmail = null;

    public ?string $deliveryNotificationType = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $deliveryContext = null;

    public ?int $deliveryLinkRequestId = null;

    /**
     * @param  array<string, mixed>|null  $context
     */
    public function recordDelivery(
        ?User $user,
        string $recipientEmail,
        string $notificationType,
        ?array $context = null,
        ?InvitationLinkRequest $linkRequest = null,
    ): static {
        $this->deliveryUserId = $user?->getKey();
        $this->deliveryRecipientEmail = $recipientEmail;
        $this->deliveryNotificationType = $notificationType;
        $this->deliveryContext = $context;
        $this->deliveryLinkRequestId = $linkRequest?->getKey();
        $this->afterCommit = true;

        return $this;
    }

    /**
     * Send the message and record a successful delivery.
     */
    public function send($mailer)
    {
        $sent = parent::send($mailer);

        if ($this->deliveryNotificationType !== null && $this->deliveryRecipientEmail !== null) {
            $this->persistDeliveryOutcome(
                fn (NotificationDeliveryRecorder $recorder, ?User $user): ?NotificationDelivery => $recorder->recordSuccess(
                    $user,
                    $this->deliveryRecipientEmail,
                    $this->deliveryNotificationType,
                    $this->deliveryContext,
                ),
            );
        }

        return $sent;
    }

    /**
     * Record a failed delivery when the queue job fails.
     */
    public function failed(Throwable $exception): void
    {
        if ($this->deliveryNotificationType === null || $this->deliveryRecipientEmail === null) {
            return;
        }

        $this->persistDeliveryOutcome(
            fn (NotificationDeliveryRecorder $recorder, ?User $user): ?NotificationDelivery => $recorder->recordFailure(
                $user,
                $this->deliveryRecipientEmail,
                $this->deliveryNotificationType,
                $exception,
                $this->deliveryContext,
            ),
        );
    }

    /**
     * @param  callable(NotificationDeliveryRecorder, ?User): ?NotificationDelivery  $record
     */
    private function persistDeliveryOutcome(callable $record): void
    {
        try {
            $recorder = app(NotificationDeliveryRecorder::class);
            $user = $this->deliveryUserId !== null
                ? User::query()->find($this->deliveryUserId)
                : null;

            $delivery = $record($recorder, $user);

            if ($delivery !== null && $this->deliveryLinkRequestId !== null) {
                InvitationLinkRequest::query()
                    ->find($this->deliveryLinkRequestId)
                    ?->forceFill(['delivery_id' => $delivery->getKey()])
                    ->save();
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}

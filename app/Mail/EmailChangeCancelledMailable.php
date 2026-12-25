<?php

namespace App\Mail;

use App\Mail\Concerns\RecordsNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * The advance notice sent to the current verified address when an
 * administrator cancels a pending email change.
 *
 * The message confirms that the current verified address is unchanged and
 * deliberately omits internal administrative details.
 */
class EmailChangeCancelledMailable extends Mailable implements ShouldQueue
{
    use Queueable, RecordsNotificationDelivery, SerializesModels;

    /**
     * Create a new message.
     */
    public function __construct(
        public readonly string $currentEmail,
        public readonly ?string $pendingEmail = null,
        public readonly ?string $reason = null,
    ) {}

    /**
     * Build the text-only message.
     *
     * @return $this
     */
    public function build(): static
    {
        return $this
            ->subject('Your '.(string) config('app.name', 'UAC').' email change was cancelled')
            ->text('mail.email-change.cancelled');
    }
}

<?php

namespace App\Mail;

use App\Mail\Concerns\RecordsNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Mandatory security notice sent after an account password change.
 *
 * The message never contains the new password or any other credential.
 */
class PasswordChangedMailable extends Mailable implements ShouldQueue
{
    use Queueable, RecordsNotificationDelivery, SerializesModels;

    public function __construct(
        public readonly string $accountEmail,
    ) {}

    /**
     * @return $this
     */
    public function build(): static
    {
        return $this
            ->subject((string) config('app.name', 'UAC').' password has been changed')
            ->text('mail.account.password-changed');
    }
}

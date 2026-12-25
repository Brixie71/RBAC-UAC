<?php

namespace App\Mail;

use App\Mail\Concerns\RecordsNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * The forced password-reset link sent when an administrator requires an
 * account holder to reset their password.
 *
 * Raw tokens only ever travel inside this email; they are never persisted,
 * logged, or audited. The new password is chosen by the account holder and
 * is never emailed by anyone.
 */
class PasswordResetMailable extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, RecordsNotificationDelivery, SerializesModels;

    /**
     * Create a new message.
     */
    public function __construct(
        public readonly string $resetUrl,
        public readonly int $expiresInMinutes,
    ) {}

    /**
     * Build the text-only message.
     *
     * @return $this
     */
    public function build(): static
    {
        return $this
            ->subject('Reset your '.(string) config('app.name', 'UAC').' password')
            ->text('mail.password-reset.forced');
    }
}

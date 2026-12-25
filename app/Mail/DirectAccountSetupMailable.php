<?php

namespace App\Mail;

use App\Mail\Concerns\RecordsNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * The direct account-setup link for accounts created directly by an
 * administrator.
 *
 * Raw tokens only ever travel inside this email; they are never persisted,
 * logged, or audited.
 */
class DirectAccountSetupMailable extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, RecordsNotificationDelivery, SerializesModels;

    /**
     * Create a new message.
     */
    public function __construct(
        public readonly string $setupUrl,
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
            ->subject('Set up your '.(string) config('app.name', 'UAC').' account')
            ->text('mail.invitation.password-setup');
    }
}

<?php

namespace App\Mail;

use App\Mail\Concerns\RecordsNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Mandatory security notice sent when an administrator changes a user's
 * levels or role preset.
 */
class AccessChangedMailable extends Mailable implements ShouldQueue
{
    use Queueable, RecordsNotificationDelivery, SerializesModels;

    /**
     * @param  array<int, string>  $previousLevelNames
     * @param  array<int, string>  $newLevelNames
     */
    public function __construct(
        public readonly array $previousLevelNames,
        public readonly array $newLevelNames,
        public readonly ?string $roleName = null,
    ) {}

    /**
     * @return $this
     */
    public function build(): static
    {
        return $this
            ->subject((string) config('app.name', 'UAC').' access has changed')
            ->text('mail.account.access-changed');
    }
}

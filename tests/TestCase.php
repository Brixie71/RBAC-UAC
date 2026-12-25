<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

abstract class TestCase extends BaseTestCase
{
    /**
     * @var array<int, Mailable>
     */
    private array $processedQueuedMailables = [];

    /**
     * Run matching queued mailables through the worker success path once.
     */
    protected function workQueuedMailables(?string $mailableClass = null, ?callable $filter = null): int
    {
        $processed = 0;

        foreach (Mail::queued($mailableClass ?? Mailable::class, $filter ?? static fn (): bool => true) as $mailable) {
            if (isset($this->processedQueuedMailables[spl_object_id($mailable)])) {
                continue;
            }

            (new SendQueuedMailable($mailable))->handle(Mail::getFacadeRoot());
            $this->processedQueuedMailables[spl_object_id($mailable)] = $mailable;
            $processed++;
        }

        return $processed;
    }

    /**
     * Run matching queued mailables through the worker failure path once.
     */
    protected function failQueuedMailables(string $mailableClass, Throwable $exception, ?callable $filter = null): int
    {
        $failed = 0;

        foreach (Mail::queued($mailableClass, $filter ?? static fn (): bool => true) as $mailable) {
            if (isset($this->processedQueuedMailables[spl_object_id($mailable)])) {
                continue;
            }

            (new SendQueuedMailable($mailable))->failed($exception);
            $this->processedQueuedMailables[spl_object_id($mailable)] = $mailable;
            $failed++;
        }

        return $failed;
    }
}

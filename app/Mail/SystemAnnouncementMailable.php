<?php

namespace App\Mail;

use App\Mail\Concerns\RecordsNotificationDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Optional-category system announcement: maintenance notices and release
 * announcements composed by an administrator.
 */
class SystemAnnouncementMailable extends Mailable implements ShouldQueue
{
    use Queueable, RecordsNotificationDelivery, SerializesModels;

    public function __construct(
        public readonly string $announcementSubject,
        public readonly string $announcementBody,
    ) {}

    /**
     * @return $this
     */
    public function build(): static
    {
        $appUrl = (string) config('app.url');

        $shared = [
            'settingsUrl' => route('notifications.settings'),
            'appName' => (string) config('app.name', 'UAC'),
            'appUrl' => $appUrl,
            'year' => now()->year,
        ];

        return $this
            ->subject($this->announcementSubject)
            ->view('mail.announcement.system', $shared + [
                'subject' => $this->announcementSubject,
                'preheader' => $this->preheader(),
                'bodyParagraphs' => $this->bodyParagraphs(),
                'appHost' => $this->appHost($appUrl),
            ])
            ->text('mail.announcement.system-text', $shared + [
                'subject' => $this->announcementSubject,
                'body' => $this->announcementBody,
            ]);
    }

    private function preheader(): string
    {
        return Str::limit(Str::squish($this->announcementBody), 100);
    }

    /**
     * @return array<int, string>
     */
    private function bodyParagraphs(): array
    {
        $paragraphs = preg_split('/\n{2,}/', trim(e($this->announcementBody))) ?: [];

        return array_map(
            fn (string $paragraph): string => $this->linkify(nl2br($paragraph, false)),
            $paragraphs,
        );
    }

    private function linkify(string $html): string
    {
        return preg_replace_callback(
            '~https?://[^\s<]+~',
            function (array $matches): string {
                $url = rtrim($matches[0], '.,;:!?)]}');
                $trailing = substr($matches[0], strlen($url));

                return '<a class="link" href="'.$url.'" target="_blank" style="color:#4f46e5; text-decoration:underline;">'.$url.'</a>'.$trailing;
            },
            $html,
        ) ?? $html;
    }

    private function appHost(string $appUrl): string
    {
        $host = (string) parse_url($appUrl, PHP_URL_HOST);

        if ($host === '') {
            return (string) config('app.name', 'UAC');
        }

        $port = parse_url($appUrl, PHP_URL_PORT);

        return $port ? $host.':'.$port : $host;
    }
}

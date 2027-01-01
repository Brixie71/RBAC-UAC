<?php

namespace Tests\Feature\Services\Blood;

use App\Services\Blood\BloodClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class BloodClientTest extends TestCase
{
    public function test_disabled_client_uses_php_fallbacks_without_http_requests(): void
    {
        config([
            'uac.blood.enabled' => false,
            'services.blood.url' => 'http://blood.test',
        ]);
        Http::fake();

        $client = $this->app->make(BloodClient::class);

        $this->assertSame([
            'notification_type' => 'system_announcement',
            'total' => 3,
            'dispatched' => 2,
            'failed' => 1,
            'results' => [
                ['recipient_id' => 1, 'status' => 'dispatched', 'reason' => null],
                ['recipient_id' => 0, 'status' => 'failed', 'reason' => 'invalid recipient id'],
                ['recipient_id' => 3, 'status' => 'dispatched', 'reason' => null],
            ],
        ], $client->fanout([1, 0, 3], 'system_announcement', 2));

        $items = [
            ['profile' => ['age' => 20], 'status' => 'active'],
            ['profile' => ['age' => 17], 'status' => 'active'],
            ['profile' => ['age' => 30], 'status' => 'inactive'],
        ];

        $this->assertSame(
            [$items[0]],
            $client->filter($items, '(.profile.age >= 18 && .status == "active") || .status == "pending"'),
        );

        Http::assertNothingSent();
    }

    public function test_filter_fallback_supports_nested_paths_operators_and_null(): void
    {
        config(['uac.blood.enabled' => false]);

        $client = $this->app->make(BloodClient::class);
        $items = [
            ['profile' => ['age' => 20], 'status' => 'active'],
            ['profile' => ['age' => 17], 'status' => 'active'],
            ['profile' => ['age' => 30], 'status' => 'inactive'],
            ['other' => 1],
        ];

        $this->assertSame([$items[1]], $client->filter($items, '.profile.age < 18'));
        $this->assertSame([$items[2], $items[3]], $client->filter($items, '.status != "active"'));
        $this->assertSame([$items[3]], $client->filter($items, '.status == null'));
    }

    public function test_enabled_client_posts_to_blood_fanout(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);
        Http::fake([
            'http://blood.test/fanout' => Http::response([
                'notification_type' => 'security_alert',
                'total' => 2,
                'dispatched' => 2,
                'failed' => 0,
                'results' => [
                    ['recipient_id' => 1, 'status' => 'dispatched', 'reason' => null],
                    ['recipient_id' => 2, 'status' => 'dispatched', 'reason' => null],
                ],
            ], 200),
        ]);

        $client = $this->app->make(BloodClient::class);
        $result = $client->fanout([1, 2], 'security_alert', 4);

        $this->assertSame(2, $result['dispatched']);
        $this->assertSame('dispatched', $result['results'][0]['status']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://blood.test/fanout'
                && $request->method() === 'POST'
                && $request['recipients'] === [1, 2]
                && $request['notification_type'] === 'security_alert'
                && $request['max_concurrency'] === 4;
        });
    }

    public function test_enabled_client_posts_to_blood_filter(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);
        Http::fake([
            'http://blood.test/filter' => Http::response([['age' => 21]], 200),
        ]);

        $client = $this->app->make(BloodClient::class);
        $result = $client->filter([['age' => 17], ['age' => 21]], '.age >= 18');

        $this->assertSame([['age' => 21]], $result);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://blood.test/filter'
                && $request->method() === 'POST'
                && $request['items'] === [['age' => 17], ['age' => 21]]
                && $request['filter'] === '.age >= 18';
        });
    }

    public function test_enabled_client_falls_back_when_blood_is_unavailable(): void
    {
        config([
            'uac.blood.enabled' => true,
            'services.blood.url' => 'http://blood.test',
        ]);
        Http::fake([
            'http://blood.test/fanout' => Http::response(['error' => 'down'], 503),
            'http://blood.test/filter' => Http::response('down', 500),
        ]);

        $client = $this->app->make(BloodClient::class);

        $fanout = $client->fanout([1, 0], 'system_announcement');
        $this->assertSame(1, $fanout['dispatched']);
        $this->assertSame(1, $fanout['failed']);
        $this->assertSame('invalid recipient id', $fanout['results'][1]['reason']);

        $this->assertSame(
            [['age' => 21]],
            $client->filter([['age' => 17], ['age' => 21]], '.age >= 18'),
        );
    }

    public function test_rejects_invalid_fanout_inputs_and_filter_expressions(): void
    {
        config(['uac.blood.enabled' => false]);
        $client = $this->app->make(BloodClient::class);

        $this->expectException(InvalidArgumentException::class);
        $client->fanout([1], '   ');
    }

    public function test_rejects_negative_recipient_ids(): void
    {
        config(['uac.blood.enabled' => false]);
        $client = $this->app->make(BloodClient::class);

        $this->expectException(InvalidArgumentException::class);
        $client->fanout([1, -2], 'system_announcement');
    }

    public function test_rejects_invalid_filter_expression_in_fallback(): void
    {
        config(['uac.blood.enabled' => false]);
        $client = $this->app->make(BloodClient::class);

        $this->expectException(InvalidArgumentException::class);
        $client->filter([['age' => 20]], '.age >=');
    }

    public function test_config_entries_exist_with_safe_defaults(): void
    {
        $this->assertFalse((bool) config('uac.blood.enabled', false));
        $this->assertStringStartsWith('http', (string) config('services.blood.url'));
        $this->assertGreaterThan(0, (int) config('services.blood.timeout'));
    }
}

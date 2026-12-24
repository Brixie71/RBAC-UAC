<?php

namespace Tests\Feature\Services\Theme;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Settings\AppSettings;
use App\Services\Theme\BrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BrandingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_update_branding_persists_values_and_audits_changed_keys(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);

        $result = $service->updateBranding([
            'brand_name' => 'Acme Portal',
            'brand_default_accent' => 'violet',
            'brand_custom_color' => '#0ea5e9',
            'login_welcome_text' => 'Welcome to Acme.',
            'footer_text' => 'Acme footer',
            'support_url' => 'https://support.example.test',
        ], [], $actor, '203.0.113.20');

        $this->assertIsArray($result['warnings']);
        $this->assertTrue(
            collect($result['warnings'])->contains(fn (string $warning): bool => str_contains($warning, 'darkened automatically')),
        );
        $this->assertSame('Acme Portal', $this->app->make(AppSettings::class)->get('brand.name'));
        $this->assertSame('#0ea5e9', $this->app->make(AppSettings::class)->get('brand.custom_color'));

        $branding = $service->branding();
        $this->assertSame('#0ea5e9', $branding['custom_color']);
        $this->assertStringContainsString("html[data-accent='brand']", $branding['brand_style']);
        $this->assertStringContainsString('--color-indigo-600', $branding['brand_style']);

        $audits = AuditLog::query()->where('action', 'settings.changed')->get();
        $this->assertCount(6, $audits);
        $this->assertTrue($audits->contains(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'brand.name'
            && $log->new_values['new'] === 'Acme Portal'
            && $log->new_values['ip'] === '203.0.113.20'
            && $log->user_id === $actor->getKey()));
    }

    public function test_login_logo_size_is_validated_persisted_and_audited(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);

        $this->assertSame('medium', $service->branding()['login_logo_size']);

        $service->updateBranding([
            'brand_default_accent' => 'default',
            'brand_custom_color' => '',
            'login_logo_size' => 'xl',
        ], [], $actor, '203.0.113.9');

        $settings = $this->app->make(AppSettings::class);
        $this->assertSame('xl', $settings->get('login.logo_size'));
        $this->assertSame('xl', $service->branding()['login_logo_size']);

        $audit = AuditLog::query()->where('action', 'settings.changed')->get()
            ->first(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'login.logo_size');
        $this->assertNotNull($audit);
        $this->assertSame('medium', $audit->old_values['old']);
        $this->assertSame('xl', $audit->new_values['new']);
        $this->assertSame('203.0.113.9', $audit->new_values['ip']);
        $this->assertSame($actor->getKey(), $audit->user_id);

        try {
            $service->updateBranding([
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
                'login_logo_size' => 'giant',
            ], [], $actor);
            $this->fail('Expected invalid login logo size rejection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('login_logo_size', $exception->errors());
        }

        $this->assertSame('xl', $settings->get('login.logo_size'));
    }

    public function test_brand_default_accent_requires_a_custom_colour(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);

        try {
            $service->updateBranding([
                'brand_default_accent' => 'brand',
                'brand_custom_color' => '',
            ], [], $actor);
            $this->fail('Expected validation failure when brand accent has no colour.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('brand_default_accent', $exception->errors());
        }

        $this->assertDatabaseCount('app_settings', 0);
    }

    public function test_png_upload_is_stored_with_a_hashed_name_and_replaced_file_is_deleted(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);

        $first = UploadedFile::fake()->image('logo.png', 64, 64);

        $service->updateBranding([
            'brand_default_accent' => 'default',
            'brand_custom_color' => '',
        ], ['logo_light' => $first], $actor);

        $firstPath = $this->app->make(AppSettings::class)->get('brand.logo_light');
        $this->assertIsString($firstPath);
        $this->assertStringStartsWith('branding/', $firstPath);
        $this->assertStringNotContainsString('logo.png', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $uploadAudit = AuditLog::query()->where('action', 'settings.changed')->get()
            ->first(fn (AuditLog $log): bool => ($log->new_values['key'] ?? null) === 'brand.logo_light');
        $this->assertNotNull($uploadAudit);
        $this->assertSame($firstPath, $uploadAudit->new_values['new']);

        $second = UploadedFile::fake()->image('replacement.png', 80, 80);

        $service->updateBranding([
            'brand_default_accent' => 'default',
            'brand_custom_color' => '',
        ], ['logo_light' => $second], $actor);

        $secondPath = $this->app->make(AppSettings::class)->get('brand.logo_light');
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_removing_an_image_deletes_the_stored_file_and_clears_the_setting(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);

        $service->updateBranding([
            'brand_default_accent' => 'default',
            'brand_custom_color' => '',
        ], ['favicon' => UploadedFile::fake()->image('favicon.png', 32, 32)], $actor);

        $path = $this->app->make(AppSettings::class)->get('brand.favicon');
        Storage::disk('public')->assertExists($path);

        $service->updateBranding([
            'brand_default_accent' => 'default',
            'brand_custom_color' => '',
            'remove_favicon' => '1',
        ], [], $actor);

        Storage::disk('public')->assertMissing($path);
        $this->assertNull($this->app->make(AppSettings::class)->get('brand.favicon'));
    }

    public function test_svg_uploads_are_rejected(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);
        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        try {
            $service->updateBranding([
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
            ], ['logo_light' => $svg], $actor);
            $this->fail('Expected SVG upload rejection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('uploads', $exception->errors());
            $this->assertStringContainsString('SVG uploads are not accepted', $exception->errors()['uploads'][0]);
        }

        $this->assertDatabaseCount('app_settings', 0);
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_non_image_uploads_are_rejected_by_mime_validation(): void
    {
        $actor = User::factory()->create();
        $service = $this->app->make(BrandingService::class);

        try {
            $service->updateBranding([
                'brand_default_accent' => 'default',
                'brand_custom_color' => '',
            ], ['logo_light' => UploadedFile::fake()->create('logo.png', 10, 'text/plain')], $actor);
            $this->fail('Expected non-image upload rejection.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('logo_light', $exception->errors());
        }

        $this->assertDatabaseCount('app_settings', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}

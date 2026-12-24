<?php

namespace Tests\Feature\Services\Theme;

use App\Services\Theme\ColorService;
use InvalidArgumentException;
use Tests\TestCase;

class ColorServiceTest extends TestCase
{
    public function test_brand_ramp_generates_every_step_and_anchors_the_closest_lightness(): void
    {
        $colors = $this->app->make(ColorService::class);
        $ramp = $colors->brandRamp('#4f46e5');

        $this->assertSame([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950], array_keys($ramp['steps']));
        $this->assertContains($ramp['anchor'], array_keys($ramp['steps']));
        $this->assertSame('#4f46e5', $ramp['steps'][$ramp['anchor']]['hex']);

        foreach ($ramp['steps'] as $step) {
            $this->assertMatchesRegularExpression('/^oklch\(\d+\.\d{4} \d+\.\d{4} \d+\.\d{2}\)$/', $step['css']);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $step['hex']);
        }
    }

    public function test_brand_ramp_darkens_600_until_white_text_contrast_is_met(): void
    {
        $colors = $this->app->make(ColorService::class);
        $ramp = $colors->brandRamp('#fde047');

        $contrast = $colors->contrastRatio($ramp['steps'][600]['hex'], '#ffffff');

        $this->assertGreaterThanOrEqual(4.5, $contrast);
        $this->assertTrue(
            collect($ramp['warnings'])->contains(fn (string $warning): bool => str_contains($warning, 'darkened automatically')),
        );
    }

    public function test_brand_ramp_warns_when_the_brand_hue_clashes_with_reserved_status_hues(): void
    {
        $colors = $this->app->make(ColorService::class);

        foreach ([
            '#ef4444' => 'red',
            '#f59e0b' => 'amber',
            '#10b981' => 'emerald',
        ] as $hex => $statusName) {
            $warnings = implode(' ', $colors->brandRamp($hex)['warnings']);

            $this->assertStringContainsString('reserved '.$statusName.' status hue', $warnings);
        }
    }

    public function test_brand_style_remaps_indigo_variables_for_the_brand_accent(): void
    {
        $colors = $this->app->make(ColorService::class);
        $style = $colors->brandStyle('#0ea5e9');

        $this->assertStringContainsString("html[data-accent='brand'] {", $style);
        $this->assertStringContainsString('--color-indigo-50: oklch(', $style);
        $this->assertStringContainsString('--color-indigo-950: oklch(', $style);
    }

    public function test_invalid_hex_is_rejected(): void
    {
        $colors = $this->app->make(ColorService::class);

        $this->expectException(InvalidArgumentException::class);
        $colors->brandRamp('blue');
    }
}

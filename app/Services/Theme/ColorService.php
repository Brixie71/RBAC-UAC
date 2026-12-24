<?php

namespace App\Services\Theme;

use InvalidArgumentException;

/**
 * Server-side colour maths for the brand accent ramp.
 *
 * The user supplies a single hex colour. It is converted to OKLCH, anchored at
 * the closest generated lightness step, and expanded into the full 50..950
 * ramp used by the indigo utility variables. The 600 step is contrast-checked
 * against white text and darkened automatically when it falls below 4.5:1.
 */
class ColorService
{
    /**
     * @return array{r: int, g: int, b: int}
     */
    public function hexToRgb(string $hex): array
    {
        $hex = $this->normalizeHex($hex);

        return [
            'r' => hexdec(substr($hex, 1, 2)),
            'g' => hexdec(substr($hex, 3, 2)),
            'b' => hexdec(substr($hex, 5, 2)),
        ];
    }

    public function normalizeHex(string $hex): string
    {
        $hex = trim($hex);

        if (preg_match('/^#[0-9a-fA-F]{6}$/', $hex) !== 1) {
            throw new InvalidArgumentException('Brand colour must be a six-digit hex value such as #4f46e5.');
        }

        return strtolower($hex);
    }

    /**
     * Convert a hex colour to OKLCH (L 0..1, C, H degrees).
     *
     * @return array{l: float, c: float, h: float}
     */
    public function hexToOklch(string $hex): array
    {
        $rgb = $this->hexToRgb($hex);
        [$r, $g, $b] = $this->srgbToLinear($rgb['r'] / 255, $rgb['g'] / 255, $rgb['b'] / 255);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;

        $lCbrt = $l ** (1 / 3);
        $mCbrt = $m ** (1 / 3);
        $sCbrt = $s ** (1 / 3);

        $okL = 0.2104542553 * $lCbrt + 0.7936177850 * $mCbrt - 0.0040720468 * $sCbrt;
        $okA = 1.9779984951 * $lCbrt - 2.4285922050 * $mCbrt + 0.4505937099 * $sCbrt;
        $okB = 0.0259040371 * $lCbrt + 0.7827717662 * $mCbrt - 0.8086757660 * $sCbrt;

        $chroma = sqrt($okA * $okA + $okB * $okB);
        $hue = rad2deg(atan2($okB, $okA));

        if ($hue < 0) {
            $hue += 360;
        }

        return ['l' => $okL, 'c' => $chroma, 'h' => $hue];
    }

    public function oklchToHex(float $lightness, float $chroma, float $hue): string
    {
        $hueRad = deg2rad($hue);
        $okA = $chroma * cos($hueRad);
        $okB = $chroma * sin($hueRad);

        $l = ($lightness + 0.3963377774 * $okA + 0.2158037573 * $okB) ** 3;
        $m = ($lightness - 0.1055613458 * $okA - 0.0638541728 * $okB) ** 3;
        $s = ($lightness - 0.0894841775 * $okA - 1.2914855480 * $okB) ** 3;

        $r = 4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s;
        $g = -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s;
        $b = -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s;

        return sprintf(
            '#%02x%02x%02x',
            (int) round($this->clamp01($this->linearToSrgb($r)) * 255),
            (int) round($this->clamp01($this->linearToSrgb($g)) * 255),
            (int) round($this->clamp01($this->linearToSrgb($b)) * 255),
        );
    }

    /**
     * Build the brand ramp anchored at the closest configured lightness step.
     *
     * @return array{
     *     anchor: int,
     *     steps: array<int, array{l: float, c: float, h: float, css: string, hex: string}>,
     *     warnings: array<int, string>
     * }
     */
    public function brandRamp(string $hex): array
    {
        $hex = $this->normalizeHex($hex);
        $source = $this->hexToOklch($hex);
        $lightness = (array) config('theme.brand.lightness', []);
        $chroma = (array) config('theme.brand.chroma', []);
        $steps = array_keys($lightness);
        sort($steps);

        $anchor = $steps[0];
        $distance = PHP_FLOAT_MAX;

        foreach ($steps as $step) {
            $delta = abs((float) $lightness[$step] - $source['l']);

            if ($delta < $distance) {
                $distance = $delta;
                $anchor = (int) $step;
            }
        }

        $warnings = [];
        $clash = $this->hueClash($source['h']);

        if ($clash !== null) {
            $warnings[] = sprintf(
                'The selected colour is close to the reserved %s status hue. Status badges may look similar to brand accents.',
                $clash,
            );
        }

        $anchorChroma = (float) ($chroma[$anchor] ?? 1.0);
        $scale = $anchorChroma > 0 ? $source['c'] / $anchorChroma : 1.0;
        $ramp = [];

        foreach ($steps as $step) {
            $step = (int) $step;
            $stepL = $step === $anchor ? $source['l'] : (float) $lightness[$step];
            $stepC = max(0.0, min(0.37, (float) ($chroma[$step] ?? 1.0) * $scale));
            $stepH = $source['h'];

            if ($step === $anchor) {
                $stepL = $source['l'];
                $stepC = $source['c'];
            }

            $ramp[$step] = ['l' => $stepL, 'c' => $stepC, 'h' => $stepH];
        }

        $minContrast = (float) config('theme.brand.min_contrast', 4.5);
        $contrast = $this->contrastRatio($this->oklchToHex($ramp[600]['l'], $ramp[600]['c'], $ramp[600]['h']), '#ffffff');

        if ($contrast < $minContrast) {
            $darkened = false;

            while ($contrast < $minContrast && $ramp[600]['l'] > 0.28) {
                $ramp[600]['l'] = round(max(0.28, $ramp[600]['l'] - 0.015), 5);
                $darkened = true;
                $contrast = $this->contrastRatio(
                    $this->oklchToHex($ramp[600]['l'], $ramp[600]['c'], $ramp[600]['h']),
                    '#ffffff',
                );
            }

            if ($darkened) {
                $warnings[] = sprintf(
                    'The 600 shade was darkened automatically to reach %.1f:1 contrast with white text.',
                    $minContrast,
                );
            }
        }

        $resolved = [];

        foreach ($ramp as $step => $value) {
            $resolved[$step] = [
                'l' => round($value['l'], 4),
                'c' => round($value['c'], 4),
                'h' => round($value['h'], 2),
                'css' => sprintf('oklch(%.4f %.4f %.2f)', $value['l'], $value['c'], $value['h']),
                'hex' => $this->oklchToHex($value['l'], $value['c'], $value['h']),
            ];
        }

        return [
            'anchor' => $anchor,
            'steps' => $resolved,
            'warnings' => $warnings,
        ];
    }

    /**
     * Inline style block remapping the indigo ramp for the brand accent.
     */
    public function brandStyle(string $hex, string $accentKey = 'brand'): string
    {
        $ramp = $this->brandRamp($hex);
        $safeAccent = preg_replace('/[^a-z0-9-]/', '', strtolower($accentKey)) ?: 'brand';
        $lines = ["html[data-accent='{$safeAccent}'] {"];

        foreach ($ramp['steps'] as $step => $value) {
            $lines[] = "    --color-indigo-{$step}: {$value['css']};";
        }

        $lines[] = '}';

        return implode("\n", $lines);
    }

    /**
     * Contrast ratio between two hex colours (1..21).
     */
    public function contrastRatio(string $foreground, string $background): float
    {
        $a = $this->relativeLuminance($foreground);
        $b = $this->relativeLuminance($background);
        $lighter = max($a, $b);
        $darker = min($a, $b);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function relativeLuminance(string $hex): float
    {
        $rgb = $this->hexToRgb($hex);
        [$r, $g, $b] = $this->srgbToLinear($rgb['r'] / 255, $rgb['g'] / 255, $rgb['b'] / 255);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * @return array{0: float, 1: float, 2: float}
     */
    private function srgbToLinear(float $r, float $g, float $b): array
    {
        $convert = static fn (float $channel): float => $channel <= 0.04045
            ? $channel / 12.92
            : (($channel + 0.055) / 1.055) ** 2.4;

        return [$convert($r), $convert($g), $convert($b)];
    }

    private function linearToSrgb(float $channel): float
    {
        if ($channel <= 0.0031308) {
            return 12.92 * $channel;
        }

        return 1.055 * ($channel ** (1 / 2.4)) - 0.055;
    }

    private function clamp01(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }

    private function hueClash(float $hue): ?string
    {
        $tolerance = (float) config('theme.brand.status_hue_tolerance', 25.0);

        foreach ((array) config('theme.brand.status_hues', []) as $name => $statusHue) {
            $delta = abs($hue - (float) $statusHue);
            $delta = min($delta, 360 - $delta);

            if ($delta <= $tolerance) {
                return (string) $name;
            }
        }

        return null;
    }
}

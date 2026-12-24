<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validation rules shared by the preferences FormRequest and PreferenceService.
 */
class PreferenceRules
{
    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys((array) config('theme.preferences.defaults', []));
    }

    /**
     * @return array<int, string>
     */
    public static function accentKeys(): array
    {
        $keys = array_keys((array) config('theme.accents', []));

        $custom = app(AppSettings::class)->get('brand.custom_color');

        if (is_string($custom) && preg_match('/^#[0-9a-fA-F]{6}$/', $custom) === 1) {
            $keys[] = (string) config('theme.brand_accent', 'brand');
        }

        return $keys;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $defaults = (array) config('theme.preferences.defaults', []);
        $min = (int) config('theme.preferences.text_size_min', 80);
        $max = (int) config('theme.preferences.text_size_max', 150);

        return [
            'theme' => ['sometimes', 'string', Rule::in((array) config('theme.themes', []))],
            'accent' => ['sometimes', 'string', Rule::in(self::accentKeys())],
            'text_sizes' => ['sometimes', 'array:all,button,input,table'],
            'text_sizes.all' => ['sometimes', 'integer', 'min:'.$min, 'max:'.$max],
            'text_sizes.button' => ['sometimes', 'integer', 'min:'.$min, 'max:'.$max],
            'text_sizes.input' => ['sometimes', 'integer', 'min:'.$min, 'max:'.$max],
            'text_sizes.table' => ['sometimes', 'integer', 'min:'.$min, 'max:'.$max],
            'density' => ['sometimes', 'string', Rule::in(array_keys((array) config('theme.densities', [])))],
            'font_family' => ['sometimes', 'string', Rule::in(array_keys((array) config('theme.fonts', [])))],
            'sidebar_collapsed' => ['sometimes', 'boolean'],
            'landing_route' => ['sometimes', 'string', Rule::in((array) config('theme.preferences.landing_routes', []))],
            'locale' => ['sometimes', 'string', Rule::in((array) config('theme.preferences.locales', []))],
            'timezone' => ['sometimes', 'string', Rule::in((array) config('theme.preferences.timezones', []))],
            'date_format' => ['sometimes', 'string', Rule::in((array) config('theme.preferences.date_formats', []))],
            'reduce_motion' => ['sometimes', 'boolean'],
            'high_contrast' => ['sometimes', 'boolean'],
            'table_per_page' => ['sometimes', 'integer', Rule::in((array) config('theme.preferences.per_page_options', [20, 40, 60]))],
            'table_columns' => ['sometimes', 'array'],
            'table_columns.*' => ['array'],
            'table_columns.*.*' => ['string', 'max:100'],
            'dashboard_widgets' => ['sometimes', 'array'],
            'dashboard_widgets.*' => ['boolean'],
        ];
    }

    /**
     * Validate a preference payload, rejecting unknown keys.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function validate(array $input): array
    {
        $validated = Validator::make($input, self::rules())->validate();

        $unknown = array_diff(array_keys($input), self::keys());

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'preferences' => 'Unknown preference keys: '.implode(', ', $unknown).'.',
            ]);
        }

        return $validated;
    }
}

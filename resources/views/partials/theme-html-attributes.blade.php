@php
    $__themeAuth = auth()->check();
    $__themePrefs = is_array($themePreferences ?? null) ? $themePreferences : (array) config('theme.preferences.defaults', []);
    $__themeMode = in_array($__themePrefs['theme'] ?? 'system', ['light', 'dark', 'system'], true) ? ($__themePrefs['theme'] ?? 'system') : 'system';
    $__themeAccent = is_string($__themePrefs['accent'] ?? null) ? $__themePrefs['accent'] : 'default';
    $__themeDensity = is_string($__themePrefs['density'] ?? null) ? $__themePrefs['density'] : 'comfortable';
    $__themeFont = is_string($__themePrefs['font_family'] ?? null) ? $__themePrefs['font_family'] : 'sans';
    $__themeSizes = is_array($__themePrefs['text_sizes'] ?? null) ? $__themePrefs['text_sizes'] : [];
    $__scale = static fn (string $key): float => round(max(0.5, min(2.0, ((int) ($__themeSizes[$key] ?? 100)) / 100)), 3);
@endphp
class="{{ $__themeAuth && $__themeMode === 'dark' ? 'dark' : '' }}"
data-accent="{{ $__themeAccent }}"
data-density="{{ $__themeDensity }}"
data-font="{{ $__themeFont }}"
data-reduce-motion="{{ ! empty($__themePrefs['reduce_motion']) ? 'true' : 'false' }}"
data-high-contrast="{{ ! empty($__themePrefs['high_contrast']) ? 'true' : 'false' }}"
style="--ui-scale: {{ $__scale('all') }}; --btn-scale: {{ $__scale('button') }}; --input-scale: {{ $__scale('input') }}; --table-scale: {{ $__scale('table') }};"

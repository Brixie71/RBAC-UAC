<?php

namespace App\Services\Theme;

use App\Models\User;
use App\Services\Settings\AppSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Branding settings, validated image uploads, and the generated brand ramp.
 *
 * Uploaded files are stored on the public disk with hashed names. Replacing a
 * file deletes the previous one. SVG uploads are rejected because they can
 * carry executable script content.
 */
class BrandingService
{
    public const FILE_KEYS = [
        'logo_light' => 'brand.logo_light',
        'logo_dark' => 'brand.logo_dark',
        'favicon' => 'brand.favicon',
        'portal_background' => 'portal.background',
    ];

    public const REMOVE_KEYS = [
        'remove_logo_light' => 'brand.logo_light',
        'remove_logo_dark' => 'brand.logo_dark',
        'remove_favicon' => 'brand.favicon',
        'remove_portal_background' => 'portal.background',
    ];

    public function __construct(
        private readonly AppSettings $settings,
        private readonly ColorService $colors,
    ) {}

    /**
     * Branding values, public URLs, and colour-ramp analysis for the UI.
     *
     * @return array<string, mixed>
     */
    public function branding(): array
    {
        $name = $this->settings->get('brand.name');
        $customColor = $this->validHex($this->settings->get('brand.custom_color'));
        $defaultAccent = $this->settings->get('brand.default_accent', 'default');

        return [
            'name' => is_string($name) && trim($name) !== '' ? trim($name) : null,
            'logo_light' => $this->settings->get('brand.logo_light'),
            'logo_dark' => $this->settings->get('brand.logo_dark'),
            'favicon' => $this->settings->get('brand.favicon'),
            'default_accent' => is_string($defaultAccent) ? $defaultAccent : 'default',
            'custom_color' => $customColor,
            'portal_background' => $this->settings->get('portal.background'),
            'portal_slides' => $this->stringList($this->settings->get('portal.slides')),
            'portal_slide_transition' => $this->normalizeSlideTransition($this->settings->get('portal.slide_transition')),
            'login_welcome_text' => $this->settings->get('login.welcome_text'),
            'footer_text' => $this->settings->get('footer.text'),
            'footer_copyright' => $this->settings->get('footer.copyright'),
            'support_url' => $this->settings->get('support.url'),
            'logo_light_url' => $this->fileUrl($this->settings->get('brand.logo_light')),
            'logo_dark_url' => $this->fileUrl($this->settings->get('brand.logo_dark')),
            'favicon_url' => $this->fileUrl($this->settings->get('brand.favicon')),
            'portal_background_url' => $this->fileUrl($this->settings->get('portal.background')),
            'portal_background_is_video' => $this->isVideoPath($this->settings->get('portal.background')),
            'portal_slide_urls' => array_values(array_filter(array_map(
                fn (string $path): ?string => $this->fileUrl($path),
                $this->stringList($this->settings->get('portal.slides')),
            ))),
            'login_logo_size' => $this->normalizeLogoSize($this->settings->get('login.logo_size')),
            'analysis' => $customColor !== null ? $this->colors->brandRamp($customColor) : null,
            'brand_style' => $customColor !== null ? $this->colors->brandStyle($customColor) : null,
        ];
    }

    /**
     * Validate and persist the branding tab, including uploads.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $files
     * @return array{warnings: array<int, string>}
     */
    public function updateBranding(array $input, array $files, User $actor, ?string $ip = null): array
    {
        $accentKeys = array_keys((array) config('theme.accents', []));
        $accentKeys[] = (string) config('theme.brand_accent', 'brand');
        $logoSizeKeys = array_keys((array) config('theme.login_logo_sizes', []));
        $transitionKeys = array_keys((array) config('theme.portal_slide_transitions', []));

        $validated = Validator::make($input, [
            'brand_name' => ['nullable', 'string', 'max:100'],
            'brand_default_accent' => ['required', 'string', Rule::in($accentKeys)],
            'brand_custom_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'login_welcome_text' => ['nullable', 'string', 'max:500'],
            'login_logo_size' => ['sometimes', 'string', Rule::in($logoSizeKeys)],
            'footer_text' => ['nullable', 'string', 'max:500'],
            'footer_copyright' => ['nullable', 'string', 'max:500'],
            'support_url' => ['nullable', 'url', 'max:255'],
            'portal_slide_transition' => ['nullable', 'string', Rule::in($transitionKeys)],
            'remove_logo_light' => ['sometimes', 'boolean'],
            'remove_logo_dark' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
            'remove_portal_background' => ['sometimes', 'boolean'],
            'remove_portal_slides' => ['sometimes', 'boolean'],
        ])->validate();

        $brandKey = (string) config('theme.brand_accent', 'brand');
        $customColor = $this->validHex($validated['brand_custom_color'] ?? null);

        if ($validated['brand_default_accent'] === $brandKey && $customColor === null) {
            throw ValidationException::withMessages([
                'brand_default_accent' => 'Choose a custom brand colour before selecting the Brand accent as the default.',
            ]);
        }

        $minDimension = (int) config('theme.uploads.min_dimension', 16);
        $maxDimension = (int) config('theme.uploads.max_dimension', 4000);
        $maxKb = (int) config('theme.uploads.max_kb', 2048);
        $videoMaxKb = (int) config('theme.uploads.portal_video_max_kb', 20480);
        $slidesMax = (int) config('theme.uploads.portal_slides_max', 10);

        $imageRules = [
            'file',
            'mimes:png,jpg,jpeg,webp',
            'mimetypes:image/png,image/jpeg,image/webp',
            'max:'.$maxKb,
            "dimensions:min_width={$minDimension},min_height={$minDimension},max_width={$maxDimension},max_height={$maxDimension}",
        ];
        $videoRules = [
            'file',
            'mimes:mp4,webm',
            'mimetypes:video/mp4,video/webm',
            'max:'.$videoMaxKb,
        ];

        $slideUploads = array_values(array_filter(
            is_array($files['portal_slides'] ?? null) ? $files['portal_slides'] : [],
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
        $fileInputs = $files;
        unset($fileInputs['portal_slides']);
        $uploaded = array_filter($fileInputs, static fn (mixed $file): bool => $file instanceof UploadedFile);

        foreach (array_merge(array_values($uploaded), $slideUploads) as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $mime = strtolower((string) $file->getMimeType());

            if ($extension === 'svg' || $mime === 'image/svg+xml') {
                throw ValidationException::withMessages([
                    'uploads' => 'SVG uploads are not accepted. Upload a PNG, JPG, WebP, MP4, or WebM file instead.',
                ]);
            }
        }

        $fileRules = [];

        foreach (array_keys(self::FILE_KEYS) as $key) {
            $fileRules[$key] = ['nullable'];

            if ($key === 'portal_background' && ($uploaded[$key] ?? null) instanceof UploadedFile) {
                $fileRules[$key] = array_merge(
                    ['nullable'],
                    $this->looksLikeVideo($uploaded[$key]) ? $videoRules : $imageRules,
                );
            } elseif ($key !== 'portal_background') {
                $fileRules[$key] = array_merge(['nullable'], $imageRules);
            }
        }

        if ($uploaded !== []) {
            Validator::make($uploaded, $fileRules)->validate();
        }

        if ($slideUploads !== []) {
            Validator::make(['portal_slides' => $slideUploads], [
                'portal_slides' => ['array', 'max:'.$slidesMax],
                'portal_slides.*' => $imageRules,
            ])->validate();
        }

        $values = [
            'brand.name' => $this->nullableString($validated['brand_name'] ?? null),
            'brand.default_accent' => $validated['brand_default_accent'],
            'brand.custom_color' => $customColor,
            'portal.slide_transition' => isset($validated['portal_slide_transition'])
                ? $this->normalizeSlideTransition($validated['portal_slide_transition'])
                : $this->normalizeSlideTransition($this->settings->get('portal.slide_transition')),
            'login.welcome_text' => $this->nullableString($validated['login_welcome_text'] ?? null),
            'login.logo_size' => array_key_exists('login_logo_size', $validated)
                ? $this->normalizeLogoSize($validated['login_logo_size'])
                : $this->normalizeLogoSize($this->settings->get('login.logo_size')),
            'footer.text' => $this->nullableString($validated['footer_text'] ?? null),
            'footer.copyright' => $this->nullableString($validated['footer_copyright'] ?? null),
            'support.url' => $this->nullableString($validated['support_url'] ?? null),
        ];

        foreach (self::FILE_KEYS as $inputKey => $settingKey) {
            $file = $uploaded[$inputKey] ?? null;
            $remove = filter_var($input[$this->removeKeyFor($inputKey)] ?? false, FILTER_VALIDATE_BOOLEAN);
            $old = $this->settings->get($settingKey);

            if ($file !== null) {
                $path = $file->store('branding', 'public');

                if (! is_string($path) || $path === '') {
                    throw ValidationException::withMessages([
                        $inputKey => 'The image could not be stored. Please try again.',
                    ]);
                }

                if (is_string($old) && $old !== '') {
                    Storage::disk('public')->delete($old);
                }

                $values[$settingKey] = $path;
            } elseif ($remove) {
                if (is_string($old) && $old !== '') {
                    Storage::disk('public')->delete($old);
                }

                $values[$settingKey] = null;
            }
        }

        $oldSlides = $this->stringList($this->settings->get('portal.slides'));
        $removeSlides = filter_var($input['remove_portal_slides'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($slideUploads !== []) {
            $newSlides = [];

            foreach ($slideUploads as $slide) {
                $path = $slide->store('branding', 'public');

                if (! is_string($path) || $path === '') {
                    throw ValidationException::withMessages([
                        'portal_slides' => 'A slideshow image could not be stored. Please try again.',
                    ]);
                }

                $newSlides[] = $path;
            }

            foreach ($oldSlides as $oldSlide) {
                Storage::disk('public')->delete($oldSlide);
            }

            $values['portal.slides'] = $newSlides;
        } elseif ($removeSlides) {
            foreach ($oldSlides as $oldSlide) {
                Storage::disk('public')->delete($oldSlide);
            }

            $values['portal.slides'] = [];
        }

        $this->settings->putMany($values, $actor, $ip);

        $warnings = [];

        if ($customColor !== null) {
            $warnings = $this->colors->brandRamp($customColor)['warnings'];
        }

        return ['warnings' => $warnings];
    }

    public function fileUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    private function removeKeyFor(string $fileKey): string
    {
        return 'remove_'.$fileKey;
    }

    private function looksLikeVideo(UploadedFile $file): bool
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        return in_array($extension, ['mp4', 'webm'], true) || str_starts_with($mime, 'video/');
    }

    private function isVideoPath(mixed $path): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'webm'], true);
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn (mixed $item): bool => is_string($item) && trim($item) !== ''));
    }

    private function normalizeSlideTransition(mixed $value): string
    {
        $transitions = (array) config('theme.portal_slide_transitions', []);
        $default = array_key_exists('fade', $transitions) ? 'fade' : (string) (array_key_first($transitions) ?? 'fade');

        return is_string($value) && array_key_exists($value, $transitions) ? $value : $default;
    }

    private function normalizeLogoSize(mixed $value): string
    {
        $sizes = (array) config('theme.login_logo_sizes', []);
        $default = array_key_exists('medium', $sizes) ? 'medium' : (string) (array_key_first($sizes) ?? 'medium');

        return is_string($value) && array_key_exists($value, $sizes) ? $value : $default;
    }

    private function validHex(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1
            ? strtolower($value)
            : null;
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}

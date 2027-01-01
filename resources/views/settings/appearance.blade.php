@extends('layouts.app')

@section('title', 'Appearance & Settings')

@section('content')
    @php
        $tabLabels = [
            'branding' => 'Branding',
            'policies' => 'Policies',
            'layout' => 'Layout',
            'operations' => 'Operations',
        ];
        $currentBrandDefault = old('brand_default_accent', $branding['default_accent'] ?? 'default');
        $currentCustomColor = old('brand_custom_color', $branding['custom_color'] ?? '');
        $loginLogoSizes = $loginLogoSizes ?? [];
        $loginLogoSizeKeys = array_keys($loginLogoSizes);
        $currentLoginLogoSize = (string) old('login_logo_size', $branding['login_logo_size'] ?? 'medium');
        if (ctype_digit($currentLoginLogoSize) && isset($loginLogoSizeKeys[(int) $currentLoginLogoSize])) {
            $currentLoginLogoSize = (string) $loginLogoSizeKeys[(int) $currentLoginLogoSize];
        }
        if (! array_key_exists($currentLoginLogoSize, $loginLogoSizes)) {
            $currentLoginLogoSize = array_key_exists('medium', $loginLogoSizes) ? 'medium' : (string) ($loginLogoSizeKeys[0] ?? 'medium');
        }
        $currentLoginLogoIndex = array_search($currentLoginLogoSize, $loginLogoSizeKeys, true);
        $currentLoginLogoIndex = $currentLoginLogoIndex === false ? 0 : $currentLoginLogoIndex;
        $loginLogoLabels = [];
        foreach ($loginLogoSizes as $sizeKey => $sizeMeta) {
            $loginLogoLabels[$sizeKey] = (string) ($sizeMeta['label'] ?? $sizeKey);
        }
        $portalSlideTransitions = $portalSlideTransitions ?? [];
        $currentSlideTransition = (string) old('portal_slide_transition', $branding['portal_slide_transition'] ?? 'fade');
        if (! array_key_exists($currentSlideTransition, $portalSlideTransitions)) {
            $currentSlideTransition = (string) (array_key_first($portalSlideTransitions) ?? 'fade');
        }
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-6">
        <header class="space-y-1.5">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900 dark:text-white">Appearance &amp; Settings</h1>
            <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                Manage branding, theme policies, layout, and operational settings. Every change is recorded in the audit log.
            </p>
        </header>

        <nav aria-label="Settings sections" class="flex flex-wrap gap-2">
            @foreach ($tabs as $tabKey)
                <a
                    href="{{ route('list.AppearanceSettings.php', ['tab' => $tabKey]) }}"
                    @if ($tab === $tabKey) aria-current="page" @endif
                    @class([
                        'inline-flex min-h-10 items-center rounded-lg px-3.5 py-2 text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                        'bg-indigo-600 text-white shadow-sm' => $tab === $tabKey,
                        'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' => $tab !== $tabKey,
                    ])
                >
                    {{ $tabLabels[$tabKey] }}
                </a>
            @endforeach
        </nav>

        @if ($tab === 'branding')
            <form
                method="POST"
                action="{{ route('update.AppearanceSettings.php') }}"
                enctype="multipart/form-data"
                class="space-y-6"
                data-branding-form
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="branding">

                @if (! empty($branding['analysis']['warnings'] ?? []))
                    <div role="status" class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
                        <p class="font-semibold">Brand colour notes</p>
                        <ul class="mt-1 list-disc space-y-1 pl-5">
                            @foreach ($branding['analysis']['warnings'] as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section aria-labelledby="branding-identity-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="branding-identity-heading" class="text-base font-semibold text-slate-900 dark:text-white">Identity</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Application name, welcome text, footer text, and support link.</p>
                    </div>

                    <div class="grid gap-5 px-5 py-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                        <div class="space-y-4">
                            <div>
                                <label for="brand-name" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Application name</label>
                                <input id="brand-name" name="brand_name" type="text" maxlength="100" value="{{ old('brand_name', $branding['name'] ?? '') }}"
                                    data-preview-name
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('brand_name')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="login-welcome-text" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Login welcome text</label>
                                <textarea id="login-welcome-text" name="login_welcome_text" rows="2" maxlength="500"
                                    data-preview-welcome
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">{{ old('login_welcome_text', $branding['login_welcome_text'] ?? '') }}</textarea>
                                @error('login_welcome_text')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="footer-text" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Footer text</label>
                                <input id="footer-text" name="footer_text" type="text" maxlength="500" value="{{ old('footer_text', $branding['footer_text'] ?? '') }}"
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('footer_text')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="footer-copyright" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Footer copyright text</label>
                                <textarea id="footer-copyright" name="footer_copyright" rows="2" maxlength="500"
                                    placeholder="Gerona Junior College, All rights Reserved"
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">{{ old('footer_copyright', $branding['footer_copyright'] ?? '') }}</textarea>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">The current year ({{ now()->year }}) is added automatically before this text.</p>
                                @error('footer_copyright')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="support-url" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Support URL</label>
                                <input id="support-url" name="support_url" type="url" maxlength="255" value="{{ old('support_url', $branding['support_url'] ?? '') }}"
                                    placeholder="https://support.example.test"
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('support_url')
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <aside aria-label="Branding live preview" class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Live preview</p>
                            <div class="mt-3 rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                                <p class="text-base font-semibold" data-preview-name-output>{{ $branding['name'] ?? config('app.name', 'UAC') }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400" data-preview-welcome-output>{{ $branding['login_welcome_text'] ?? 'Sign in to manage users, permissions and roles.' }}</p>
                                <span class="mt-3 inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-semibold text-white" data-preview-swatch
                                    style="background-color: {{ $currentCustomColor !== '' ? $currentCustomColor : '#4f46e5' }}">Aa</span>
                            </div>
                            <p class="mt-2 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">Preview updates as you type. Colour contrast and status-hue checks run when you save.</p>
                        </aside>
                    </div>
                </section>

                <section aria-labelledby="branding-colour-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="branding-colour-heading" class="text-base font-semibold text-slate-900 dark:text-white">Brand colour</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            Choose the default accent and optionally a custom brand hex colour. A full accessible ramp is generated on save.
                        </p>
                    </div>

                    <div class="grid gap-5 px-5 py-5 sm:grid-cols-2">
                        <div>
                            <label for="brand-default-accent" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Default accent</label>
                            <select id="brand-default-accent" name="brand_default_accent"
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @foreach ($accents as $accentKey => $accentMeta)
                                    <option value="{{ $accentKey }}" @selected($currentBrandDefault === $accentKey)>{{ $accentMeta['label'] ?? $accentKey }}</option>
                                @endforeach
                                <option value="brand" @selected($currentBrandDefault === 'brand')>Brand (custom colour)</option>
                            </select>
                            @error('brand_default_accent')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="brand-custom-color" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Custom brand colour (hex)</label>
                            <div class="mt-1 flex items-center gap-2">
                                <input id="brand-custom-color" name="brand_custom_color" type="text" value="{{ $currentCustomColor }}"
                                    placeholder="#4f46e5" pattern="^#[0-9a-fA-F]{6}$" maxlength="7"
                                    data-preview-color
                                    class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                <input type="color" aria-label="Pick custom brand colour" value="{{ $currentCustomColor !== '' ? $currentCustomColor : '#4f46e5' }}"
                                    data-preview-color-picker
                                    class="h-9 w-12 cursor-pointer rounded-lg border border-slate-200 bg-white p-1 dark:border-slate-700 dark:bg-slate-950">
                            </div>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Leave empty to disable the Brand accent. Red, amber and emerald are reserved for status meaning.</p>
                            @error('brand_custom_color')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section aria-labelledby="branding-uploads-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="branding-uploads-heading" class="text-base font-semibold text-slate-900 dark:text-white">Logos and images</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            PNG, JPG, or WebP only; SVG uploads are rejected. Files are stored with hashed names and replaced files are removed.
                        </p>
                    </div>

                    <div class="grid gap-5 px-5 py-5 sm:grid-cols-2">
                        @foreach ([
                            'logo_light' => ['label' => 'Light logo', 'url_key' => 'logo_light_url', 'key' => 'brand.logo_light', 'hint' => 'Recommended 320 × 80 px (transparent PNG or WebP), shown at 32 px height.'],
                            'logo_dark' => ['label' => 'Dark logo', 'url_key' => 'logo_dark_url', 'key' => 'brand.logo_dark', 'hint' => 'Recommended 320 × 80 px (transparent PNG or WebP), shown at 32 px height.'],
                            'favicon' => ['label' => 'Favicon', 'url_key' => 'favicon_url', 'key' => 'brand.favicon', 'hint' => 'Recommended 64 × 64 px square PNG or WebP.'],
                            'portal_background' => ['label' => 'Portal background', 'url_key' => 'portal_background_url', 'key' => 'portal.background', 'hint' => 'Recommended 1920 × 1080 px (16:9) JPG/WebP image or MP4/WebM video. Video loops automatically.'],
                        ] as $uploadKey => $uploadMeta)
                            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                <label for="upload-{{ $uploadKey }}" class="block text-sm font-medium text-slate-700 dark:text-slate-300">{{ $uploadMeta['label'] }}</label>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    @if ($uploadKey === 'portal_background')
                                        {{ $uploadMeta['hint'] }} Images max 2 MB (up to 4000 px per side), videos max 20 MB.
                                    @else
                                        {{ $uploadMeta['hint'] }} Max 2 MB, up to 4000 px per side.
                                    @endif
                                </p>
                                @if (! empty($branding[$uploadMeta['url_key']]))
                                    <div class="mt-2 flex items-center gap-3">
                                        @if ($uploadKey === 'portal_background' && ! empty($branding['portal_background_is_video']))
                                            <video src="{{ $branding[$uploadMeta['url_key']] }}" class="h-14 w-auto max-w-40 rounded border border-slate-200 bg-slate-950 object-cover" muted loop autoplay playsinline aria-label="Portal background preview"></video>
                                        @else
                                            <img src="{{ $branding[$uploadMeta['url_key']] }}" alt="{{ $uploadMeta['label'] }} preview" class="h-10 w-auto max-w-32 rounded border border-slate-200 bg-slate-50 object-contain p-1 dark:border-slate-700 dark:bg-slate-950">
                                        @endif
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                            <input type="checkbox" name="remove_{{ $uploadKey }}" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                            Remove
                                        </label>
                                    </div>
                                @endif
                                <input id="upload-{{ $uploadKey }}" name="{{ $uploadKey }}" type="file" accept="{{ $uploadKey === 'portal_background' ? 'image/png,image/jpeg,image/webp,video/mp4,video/webm' : 'image/png,image/jpeg,image/webp' }}"
                                    class="mt-2 block w-full cursor-pointer text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-slate-400 dark:file:bg-indigo-500/10 dark:file:text-indigo-300">
                                @error($uploadKey)
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-200 px-5 py-5 dark:border-slate-800">
                        <label for="upload-portal-slides" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Portal background slideshow</label>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Upload up to 10 JPG, PNG, or WebP images (max 2 MB each, up to 4000 px per side). New uploads replace the current slideshow. When slides exist, the slideshow is used on the portal instead of the single background.
                        </p>
                        @if (! empty($branding['portal_slide_urls']))
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($branding['portal_slide_urls'] as $slideIndex => $slideUrl)
                                    <img src="{{ $slideUrl }}" alt="Slideshow image {{ $slideIndex + 1 }}" class="h-14 w-24 rounded border border-slate-200 bg-slate-50 object-cover dark:border-slate-700 dark:bg-slate-950">
                                @endforeach
                            </div>
                            <label class="mt-3 inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <input type="checkbox" name="remove_portal_slides" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                Remove slideshow
                            </label>
                        @endif
                        <input id="upload-portal-slides" name="portal_slides[]" type="file" multiple accept="image/png,image/jpeg,image/webp"
                            class="mt-2 block w-full cursor-pointer text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-slate-400 dark:file:bg-indigo-500/10 dark:file:text-indigo-300">
                        @error('portal_slides')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                        @error('portal_slides.*')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror

                        <div class="mt-4 max-w-sm">
                            <label for="portal-slide-transition" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Slideshow transition</label>
                            <select id="portal-slide-transition" name="portal_slide_transition"
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @foreach ($portalSlideTransitions as $transitionKey => $transitionMeta)
                                    <option value="{{ $transitionKey }}" @selected($currentSlideTransition === $transitionKey)>{{ $transitionMeta['label'] ?? $transitionKey }}</option>
                                @endforeach
                            </select>
                            @error('portal_slide_transition')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="border-t border-slate-200 px-5 py-5 dark:border-slate-800">
                        @if ($loginLogoSizes !== [])
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <label for="login-logo-size" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Login screen logo size</label>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Fixed steps from small to extra large. Each step scales automatically for mobile, tablet, and desktop screens.
                                    </p>
                                </div>
                                <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 dark:border-indigo-900/70 dark:bg-indigo-500/10 dark:text-indigo-300" data-preview-logo-size-label>
                                    {{ $loginLogoLabels[$currentLoginLogoSize] ?? ucfirst($currentLoginLogoSize) }}
                                </span>
                            </div>
                            <div class="mt-4 flex items-center gap-3">
                                <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Small</span>
                                <input
                                    id="login-logo-size"
                                    name="login_logo_size"
                                    type="range"
                                    min="0"
                                    max="{{ max(0, count($loginLogoSizeKeys) - 1) }}"
                                    step="1"
                                    value="{{ $currentLoginLogoIndex }}"
                                    aria-valuetext="{{ $loginLogoLabels[$currentLoginLogoSize] ?? ucfirst($currentLoginLogoSize) }}"
                                    data-preview-logo-size
                                    data-logo-size-labels="{{ json_encode($loginLogoLabels) }}"
                                    class="h-2 w-full cursor-pointer accent-indigo-600 dark:accent-indigo-400"
                                >
                                <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400">XL</span>
                            </div>
                            <div class="mt-1 flex justify-between text-[11px] text-slate-500 dark:text-slate-400" aria-hidden="true">
                                @foreach ($loginLogoLabels as $sizeLabel)
                                    <span>{{ $sizeLabel }}</span>
                                @endforeach
                            </div>
                            @error('login_logo_size')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </section>

                @error('uploads')
                    <p class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/70 dark:bg-rose-500/10 dark:text-rose-300">{{ $message }}</p>
                @enderror

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                        Save branding
                    </button>
                </div>
            </form>

            <script>
                (function () {
                    var form = document.querySelector('[data-branding-form]');
                    if (!form) { return; }
                    var name = form.querySelector('[data-preview-name]');
                    var nameOutput = form.querySelector('[data-preview-name-output]');
                    var welcome = form.querySelector('[data-preview-welcome]');
                    var welcomeOutput = form.querySelector('[data-preview-welcome-output]');
                    var color = form.querySelector('[data-preview-color]');
                    var picker = form.querySelector('[data-preview-color-picker]');
                    var swatch = form.querySelector('[data-preview-swatch]');
                    var logoSize = form.querySelector('[data-preview-logo-size]');
                    var logoSizeLabel = form.querySelector('[data-preview-logo-size-label]');

                    function syncName() { if (nameOutput) { nameOutput.textContent = name.value || @json(config('app.name', 'UAC')); } }
                    function syncWelcome() { if (welcomeOutput) { welcomeOutput.textContent = welcome.value || 'Sign in to manage users, permissions and roles.'; } }
                    function syncColor(value) {
                        if (swatch && /^#[0-9a-fA-F]{6}$/.test(value || '')) { swatch.style.backgroundColor = value; }
                    }
                    function syncLogoSize() {
                        if (!logoSize || !logoSizeLabel) { return; }
                        var labels = {};
                        try { labels = JSON.parse(logoSize.dataset.logoSizeLabels || '{}'); } catch (error) { labels = {}; }
                        var keys = Object.keys(labels);
                        var index = parseInt(logoSize.value, 10) || 0;
                        var key = keys[index];
                        if (key && labels[key]) {
                            logoSizeLabel.textContent = labels[key];
                            logoSize.setAttribute('aria-valuetext', labels[key]);
                        }
                    }

                    name?.addEventListener('input', syncName);
                    welcome?.addEventListener('input', syncWelcome);
                    logoSize?.addEventListener('input', syncLogoSize);
                    color?.addEventListener('input', function () { syncColor(color.value); if (picker && /^#[0-9a-fA-F]{6}$/.test(color.value)) { picker.value = color.value; } });
                    picker?.addEventListener('input', function () { if (color) { color.value = picker.value; } syncColor(picker.value); });
                })();
            </script>
        @elseif ($tab === 'policies')
            <form method="POST" action="{{ route('update.AppearanceSettings.php') }}" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="policies">

                <section aria-labelledby="policy-global-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="policy-global-heading" class="text-base font-semibold text-slate-900 dark:text-white">Global policy</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Defaults every user starts from. Role policies override these values.</p>
                    </div>

                    <div class="space-y-5 px-5 py-5">
                        <label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-slate-700 dark:text-slate-300">Allow user customization</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">When off, the theme card is hidden and server defaults are enforced.</span>
                            </span>
                            <input type="hidden" name="policy_allow_customization" value="0">
                            <input type="checkbox" name="policy_allow_customization" value="1" @checked($globalPolicy['allow_customization'])
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                        </label>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="policy-forced-theme" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Forced theme</label>
                                <select id="policy-forced-theme" name="policy_forced_theme"
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                    <option value="" @selected($globalPolicy['forced_theme'] === null)>Not forced</option>
                                    @foreach ($themes as $theme)
                                        <option value="{{ $theme }}" @selected($globalPolicy['forced_theme'] === $theme)>{{ ucfirst($theme) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <fieldset>
                            <legend class="text-sm font-medium text-slate-700 dark:text-slate-300">Allowed accents</legend>
                            <input type="hidden" name="policy_allowed_accents_enabled" value="0">
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                <input type="checkbox" name="policy_allowed_accents_enabled" value="1" @checked(is_array($globalPolicy['allowed_accents']))
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                Restrict accents to the selected set
                            </label>
                            <div class="mt-3 flex flex-wrap gap-3">
                                @foreach ($accents as $accentKey => $accentMeta)
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 dark:border-slate-700 dark:text-slate-300">
                                        <input type="checkbox" name="policy_allowed_accents[]" value="{{ $accentKey }}"
                                            @checked(is_array($globalPolicy['allowed_accents']) && in_array($accentKey, $globalPolicy['allowed_accents'], true))
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                        <span class="inline-block h-3 w-3 rounded-full" style="background-color: {{ $accentMeta['swatch'] ?? '#4f46e5' }}" aria-hidden="true"></span>
                                        {{ $accentMeta['label'] ?? $accentKey }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="policy-font-min" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Minimum font size (%)</label>
                                <input id="policy-font-min" name="policy_font_size_min" type="number" min="80" max="150" step="5" required value="{{ old('policy_font_size_min', $globalPolicy['font_size_min']) }}"
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="policy-font-max" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Maximum font size (%)</label>
                                <input id="policy-font-max" name="policy_font_size_max" type="number" min="80" max="150" step="5" required value="{{ old('policy_font_size_max', $globalPolicy['font_size_max']) }}"
                                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            </div>
                        </div>

                        @if ($roles->isNotEmpty())
                            <fieldset>
                                <legend class="text-sm font-medium text-slate-700 dark:text-slate-300">Default theme per role</legend>
                                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                    @foreach ($roles as $role)
                                        @php
                                            $roleDefault = $globalPolicy['default_theme_per_role'][$role->role_id] ?? $globalPolicy['default_theme_per_role'][(string) $role->role_id] ?? '';
                                        @endphp
                                        <label class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-slate-700">
                                            <span class="text-slate-700 dark:text-slate-300">{{ $role->role_name }}</span>
                                            <select name="policy_default_theme_per_role[{{ $role->role_id }}]" aria-label="Default theme for {{ $role->role_name }}"
                                                class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                                <option value="" @selected($roleDefault === '')>No default</option>
                                                @foreach ($themes as $theme)
                                                    <option value="{{ $theme }}" @selected($roleDefault === $theme)>{{ ucfirst($theme) }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    </div>
                </section>

                @if ($roles->isNotEmpty())
                    <section aria-labelledby="policy-role-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <h2 id="policy-role-heading" class="text-base font-semibold text-slate-900 dark:text-white">Role overrides</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Leave a field set to inherit to use the global policy.</p>
                        </div>

                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($roles as $role)
                                @php
                                    $policy = $role->themePolicy;
                                    $in = fn (string $key, mixed $default = null) => old("roles.{$role->role_id}.{$key}", $policy?->{$key} ?? $default);
                                    $allowValue = $policy?->allow_customization === null ? '' : ($policy->allow_customization ? '1' : '0');
                                    $allowValue = old("roles.{$role->role_id}.allow_customization", $allowValue);
                                    $roleAccents = old("roles.{$role->role_id}.allowed_accents", is_array($policy?->allowed_accents) ? $policy->allowed_accents : []);
                                    $roleAccentsEnabled = is_array($policy?->allowed_accents);
                                @endphp
                                <div class="space-y-4 px-5 py-5">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $role->role_name }}</h3>
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <label class="block text-sm">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">Customization</span>
                                            <select name="roles[{{ $role->role_id }}][allow_customization]"
                                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                                <option value="" @selected($allowValue === '')>Inherit global</option>
                                                <option value="1" @selected($allowValue === '1' || $allowValue === true)>Allowed</option>
                                                <option value="0" @selected($allowValue === '0' || $allowValue === false)>Disabled</option>
                                            </select>
                                        </label>
                                        <label class="block text-sm">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">Forced theme</span>
                                            <select name="roles[{{ $role->role_id }}][forced_theme]"
                                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                                <option value="" @selected($in('forced_theme') === null || $in('forced_theme') === '')>Inherit global</option>
                                                @foreach ($themes as $theme)
                                                    <option value="{{ $theme }}" @selected($in('forced_theme') === $theme)>{{ ucfirst($theme) }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label class="block text-sm">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">Minimum font size (%)</span>
                                            <input name="roles[{{ $role->role_id }}][font_size_min]" type="number" min="80" max="150" step="5" value="{{ $in('font_size_min') }}"
                                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                        </label>
                                        <label class="block text-sm">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">Maximum font size (%)</span>
                                            <input name="roles[{{ $role->role_id }}][font_size_max]" type="number" min="80" max="150" step="5" value="{{ $in('font_size_max') }}"
                                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                        </label>
                                        <label class="block text-sm">
                                            <span class="font-medium text-slate-700 dark:text-slate-300">Default theme</span>
                                            <select name="roles[{{ $role->role_id }}][default_theme]"
                                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                                <option value="" @selected($in('default_theme') === null || $in('default_theme') === '')>Inherit global</option>
                                                @foreach ($themes as $theme)
                                                    <option value="{{ $theme }}" @selected($in('default_theme') === $theme)>{{ ucfirst($theme) }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>

                                    <fieldset>
                                        <legend class="text-sm font-medium text-slate-700 dark:text-slate-300">Allowed accents</legend>
                                        <input type="hidden" name="roles[{{ $role->role_id }}][allowed_accents_enabled]" value="0">
                                        <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                            <input type="checkbox" name="roles[{{ $role->role_id }}][allowed_accents_enabled]" value="1" @checked($roleAccentsEnabled)
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                            Restrict for this role
                                        </label>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach ($accents as $accentKey => $accentMeta)
                                                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 dark:border-slate-700 dark:text-slate-300">
                                                    <input type="checkbox" name="roles[{{ $role->role_id }}][allowed_accents][]" value="{{ $accentKey }}"
                                                        @checked(is_array($roleAccents) && in_array($accentKey, $roleAccents, true))
                                                        class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                                    {{ $accentMeta['label'] ?? $accentKey }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                        Save policies
                    </button>
                </div>
            </form>
        @elseif ($tab === 'layout')
            <form method="POST" action="{{ route('update.AppearanceSettings.php') }}" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="layout">

                <section aria-labelledby="layout-sidebar-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="layout-sidebar-heading" class="text-base font-semibold text-slate-900 dark:text-white">Sidebar menu</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Drag items to order them from top to bottom, or clear a checkbox to hide a link. Existing permission checks still decide whether a link is shown.</p>
                    </div>
                    <p class="sr-only" role="status" aria-live="polite" data-sortable-live></p>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800" data-sortable>
                        @foreach ($layout['menu_items'] as $key => $item)
                            @php $label = $item['label'] ?? ($menuDefaults[$key]['label'] ?? $key); @endphp
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3" data-sortable-item>
                                <div class="flex min-w-0 items-center gap-2">
                                    <button type="button" draggable="true" data-sortable-handle
                                        data-sortable-label="{{ $label }}"
                                        aria-label="Reorder {{ $label }}"
                                        title="Drag to reorder, or focus and press Arrow Up or Arrow Down"
                                        class="inline-flex h-7 w-6 shrink-0 cursor-grab items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 active:cursor-grabbing dark:hover:bg-slate-800 dark:hover:text-slate-300">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" />
                                            <circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" />
                                            <circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" />
                                        </svg>
                                    </button>
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300">
                                        <input type="hidden" name="menu_items[{{ $key }}][visible]" value="0">
                                        <input type="checkbox" name="menu_items[{{ $key }}][visible]" value="1" @checked($item['visible'])
                                            class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                        {{ $label }}
                                    </label>
                                </div>
                                <input type="hidden" name="menu_items[{{ $key }}][order]" value="{{ $item['order'] }}" data-sortable-order>
                            </div>
                        @endforeach
                    </div>
                    <div class="border-t border-slate-200 px-5 py-4 dark:border-slate-800">
                        <label class="inline-flex cursor-pointer items-start gap-3 text-sm">
                            <input type="hidden" name="sidebar_collapse_labels" value="0">
                            <input type="checkbox" name="sidebar_collapse_labels" value="1" @checked($layout['sidebar_collapse_labels'] ?? false)
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                            <span>
                                <span class="font-medium text-slate-700 dark:text-slate-300">Hide sidebar labels until hover</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">On desktop, the sidebar collapses to icons only and leaves the page room to expand; hovering or focusing the sidebar widens it and shows menu labels.</span>
                            </span>
                        </label>
                    </div>
                </section>

                <section aria-labelledby="layout-widgets-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="layout-widgets-heading" class="text-base font-semibold text-slate-900 dark:text-white">Dashboard widgets</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Default widget visibility; users may override their own widgets when customization is allowed.</p>
                    </div>
                    <div class="grid gap-3 px-5 py-4 sm:grid-cols-2">
                        @foreach ($widgetDefaults as $key => $meta)
                            @php $visible = $layout['dashboard_widgets'][$key] ?? ($meta['default_visible'] ?? true); @endphp
                            <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                <input type="hidden" name="dashboard_widgets[{{ $key }}]" value="0">
                                <input type="checkbox" name="dashboard_widgets[{{ $key }}]" value="1" @checked($visible)
                                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                {{ $meta['label'] ?? $key }}
                            </label>
                        @endforeach
                    </div>
                </section>

                @if ($roles->isNotEmpty())
                    <section aria-labelledby="layout-roles-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                            <h2 id="layout-roles-heading" class="text-base font-semibold text-slate-900 dark:text-white">Role layout overrides</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Enable an override to customize the sidebar order, visibility, and dashboard widgets for that role.</p>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($roles as $role)
                                @php
                                    $policy = $role->themePolicy;
                                    $hasOverride = ($policy?->menu_items !== null && $policy?->menu_items !== [])
                                        || ($policy?->dashboard_widgets !== null && $policy?->dashboard_widgets !== []);
                                @endphp
                                <details class="px-5 py-4" @if ($hasOverride) open @endif>
                                    <summary class="cursor-pointer text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $role->role_name }}</summary>
                                    <div class="mt-4 space-y-4">
                                        <input type="hidden" name="roles[{{ $role->role_id }}][override_layout]" value="0">
                                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                                            <input type="checkbox" name="roles[{{ $role->role_id }}][override_layout]" value="1" @checked($hasOverride)
                                                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                            Override layout for this role
                                        </label>

                                        <fieldset class="space-y-2">
                                            <legend class="text-xs font-semibold uppercase tracking-wide text-slate-400">Menu items</legend>
                                            <div class="space-y-2" data-sortable>
                                                @php
                                                    $roleMenuItems = [];
                                                    foreach ($menuDefaults as $menuKey => $meta) {
                                                        $override = is_array($policy?->menu_items) ? ($policy->menu_items[$menuKey] ?? null) : null;
                                                        $roleMenuItems[$menuKey] = [
                                                            'label' => $meta['label'] ?? $menuKey,
                                                            'visible' => is_array($override) ? ($override['visible'] ?? true) : ($layout['menu_items'][$menuKey]['visible'] ?? ($meta['default_visible'] ?? true)),
                                                            'order' => is_array($override) ? ($override['order'] ?? ($meta['default_order'] ?? 100)) : ($layout['menu_items'][$menuKey]['order'] ?? ($meta['default_order'] ?? 100)),
                                                        ];
                                                    }
                                                    uasort($roleMenuItems, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
                                                @endphp
                                                @foreach ($roleMenuItems as $key => $item)
                                                    <div class="flex flex-wrap items-center justify-between gap-2" data-sortable-item>
                                                        <div class="flex min-w-0 items-center gap-1.5">
                                                            <button type="button" draggable="true" data-sortable-handle
                                                                data-sortable-label="{{ $item['label'] }} for {{ $role->role_name }}"
                                                                aria-label="Reorder {{ $item['label'] }} for {{ $role->role_name }}"
                                                                title="Drag to reorder, or focus and press Arrow Up or Arrow Down"
                                                                class="inline-flex h-6 w-5 shrink-0 cursor-grab items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 active:cursor-grabbing dark:hover:bg-slate-800 dark:hover:text-slate-300">
                                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                                    <circle cx="9" cy="6" r="1.5" /><circle cx="15" cy="6" r="1.5" />
                                                                    <circle cx="9" cy="12" r="1.5" /><circle cx="15" cy="12" r="1.5" />
                                                                    <circle cx="9" cy="18" r="1.5" /><circle cx="15" cy="18" r="1.5" />
                                                                </svg>
                                                            </button>
                                                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                                                <input type="hidden" name="roles[{{ $role->role_id }}][menu_items][{{ $key }}][visible]" value="0">
                                                                <input type="checkbox" name="roles[{{ $role->role_id }}][menu_items][{{ $key }}][visible]" value="1" @checked($item['visible'])
                                                                    class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                                                {{ $item['label'] }}
                                                            </label>
                                                        </div>
                                                        <input type="hidden" name="roles[{{ $role->role_id }}][menu_items][{{ $key }}][order]" value="{{ $item['order'] }}" data-sortable-order>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </fieldset>

                                        <fieldset>
                                            <legend class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dashboard widgets</legend>
                                            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                                @foreach ($widgetDefaults as $key => $meta)
                                                    @php $widgetVisible = is_array($policy?->dashboard_widgets) && array_key_exists($key, $policy->dashboard_widgets) ? (bool) $policy->dashboard_widgets[$key] : ($layout['dashboard_widgets'][$key] ?? ($meta['default_visible'] ?? true)); @endphp
                                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                                        <input type="hidden" name="roles[{{ $role->role_id }}][dashboard_widgets][{{ $key }}]" value="0">
                                                        <input type="checkbox" name="roles[{{ $role->role_id }}][dashboard_widgets][{{ $key }}]" value="1" @checked($widgetVisible)
                                                            class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                                        {{ $meta['label'] ?? $key }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </fieldset>
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                        Save layout
                    </button>
                </div>
            </form>
        @else
            <form method="POST" action="{{ route('update.AppearanceSettings.php') }}" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="operations">

                <section aria-labelledby="operations-session-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="operations-session-heading" class="text-base font-semibold text-slate-900 dark:text-white">Session</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Idle timeout and warning shown before automatic sign-out.</p>
                    </div>
                    <div class="grid gap-5 px-5 py-5 sm:grid-cols-2">
                        <div>
                            <label for="session-timeout-minutes" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Session timeout (minutes)</label>
                            <input id="session-timeout-minutes" name="session_timeout_minutes" type="number" min="5" max="480" required
                                value="{{ old('session_timeout_minutes', $operational['session_timeout_minutes']) }}"
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            @error('session_timeout_minutes')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="idle-warning-seconds" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Idle warning (seconds)</label>
                            <input id="idle-warning-seconds" name="idle_warning_seconds" type="number" min="10" max="300" required
                                value="{{ old('idle_warning_seconds', $operational['idle_warning_seconds']) }}"
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            @error('idle_warning_seconds')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>

                <section aria-labelledby="operations-password-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="operations-password-heading" class="text-base font-semibold text-slate-900 dark:text-white">Password rules</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Rules apply to login/setup screens and are enforced on every password change.</p>
                    </div>
                    <div class="space-y-4 px-5 py-5">
                        <div class="max-w-xs">
                            <label for="password-min-length" class="block text-sm font-medium text-slate-700 dark:text-slate-300">Minimum length</label>
                            <input id="password-min-length" name="password_min_length" type="number" min="8" max="64" required
                                value="{{ old('password_min_length', $operational['password_min_length']) }}"
                                class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            @error('password_min_length')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach ([
                                'password_require_mixed_case' => 'Require mixed case',
                                'password_require_number' => 'Require a number',
                                'password_require_symbol' => 'Require a symbol',
                            ] as $key => $label)
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                                    <input type="hidden" name="{{ $key }}" value="0">
                                    <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $operational[$key]))
                                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600 dark:bg-slate-950">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section aria-labelledby="operations-maintenance-heading" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                        <h2 id="operations-maintenance-heading" class="text-base font-semibold text-slate-900 dark:text-white">Maintenance notice</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">When filled, non-administrators see this message and cannot use the app. Leave blank to disable maintenance mode.</p>
                    </div>
                    <div class="px-5 py-5">
                        <label for="maintenance-message" class="sr-only">Maintenance message</label>
                        <textarea id="maintenance-message" name="maintenance_message" rows="4" maxlength="2000"
                            class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">{{ old('maintenance_message', $operational['maintenance_message'] ?? '') }}</textarea>
                        @error('maintenance_message')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                        Save operations
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection

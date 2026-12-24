{{-- Floating theme card (light/dark mode, accent colour, text sizes).
     The server provides the effective, policy-enforced preferences; changes
     apply to localStorage immediately and are saved to /settings/preferences
     after a short debounce. --}}
@php
    $__themeContext = is_array($themeContext ?? null) ? $themeContext : [];
    $__prefs = is_array($themePreferences ?? null) ? $themePreferences : (array) config('theme.preferences.defaults', []);
    $__allowedAccents = $__themeContext['allowed_accents'] ?? array_keys((array) config('theme.accents', []));
    $__accentLabels = $__themeContext['accent_labels'] ?? [];
    $__customizationAllowed = (bool) ($__themeContext['customization_allowed'] ?? true);
    $__forcedTheme = $__themeContext['forced_theme'] ?? null;
    $__fontMin = (int) ($__themeContext['font_size_min'] ?? 80);
    $__fontMax = (int) ($__themeContext['font_size_max'] ?? 150);
    $__brandColor = $__themeContext['brand_color'] ?? null;
    $__Sizes = is_array($__prefs['text_sizes'] ?? null) ? $__prefs['text_sizes'] : [];
    $__accentOptions = [];

    foreach ((array) config('theme.accents', []) as $key => $meta) {
        if (in_array($key, $__allowedAccents, true)) {
            $__accentOptions[$key] = [
                'label' => $__accentLabels[$key] ?? (string) ($meta['label'] ?? $key),
                'swatch' => (string) ($meta['swatch'] ?? '#4f46e5'),
            ];
        }
    }

    if (in_array('brand', $__allowedAccents, true) && is_string($__brandColor) && $__brandColor !== '') {
        $__accentOptions['brand'] = [
            'label' => $__accentLabels['brand'] ?? 'Brand',
            'swatch' => $__brandColor,
        ];
    }

    $__currentAccent = (string) ($__prefs['accent'] ?? 'default');
@endphp

@if ($__customizationAllowed)
<div class="theme-panel" data-theme-panel
     data-customization-allowed="true"
     data-forced-theme="{{ $__forcedTheme ?? '' }}"
     data-font-min="{{ $__fontMin }}"
     data-font-max="{{ $__fontMax }}">
    <aside class="theme-card">
        <button
            type="button"
            class="theme-handle"
            data-theme-handle
            aria-controls="theme-card-body"
            aria-expanded="false"
            aria-label="Open theme panel"
        >
            <svg class="theme-icon-sun h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
            </svg>
            <svg class="theme-icon-moon h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>
        </button>

        <div class="theme-card-body" id="theme-card-body" aria-hidden="true" data-theme-body>
            <h2 class="theme-card-title">Theme</h2>

            <button
                type="button"
                class="theme-mode-button"
                data-theme-toggle
                aria-label="Dark mode"
                @disabled($__forcedTheme !== null)
                @if ($__forcedTheme !== null) aria-disabled="true" title="Theme is locked by an administrator" @endif
            >
                <svg class="theme-toggle-sun h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                </svg>
                <svg class="theme-toggle-moon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                </svg>
                <span data-theme-toggle-label>{{ $__forcedTheme !== null ? ucfirst($__forcedTheme).' mode (locked)' : 'Dark mode' }}</span>
            </button>

            <h3 id="theme-accent-label" class="theme-section-title">Colour</h3>
            <div class="theme-swatch-grid" role="radiogroup" aria-labelledby="theme-accent-label" data-accent-group>
                @foreach ($__accentOptions as $accentKey => $accentMeta)
                    <button
                        type="button"
                        role="radio"
                        aria-checked="{{ $__currentAccent === $accentKey ? 'true' : 'false' }}"
                        tabindex="{{ $__currentAccent === $accentKey ? '0' : '-1' }}"
                        class="theme-swatch"
                        data-accent-option="{{ $accentKey }}"
                        style="--swatch: {{ $accentMeta['swatch'] }}"
                    >
                        <span class="theme-swatch-dot" aria-hidden="true"></span>
                        <span class="theme-swatch-label">{{ $accentMeta['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <h3 id="theme-size-label" class="theme-section-title">Font size</h3>
            <div class="theme-size-list" role="group" aria-labelledby="theme-size-label" data-size-group>
                @foreach ([
                    'all' => 'All',
                    'button' => 'Button',
                    'input' => 'Input fields',
                    'table' => 'Table',
                ] as $sizeKey => $sizeLabel)
                    @php
                        $__sizeValue = (int) ($__Sizes[$sizeKey] ?? 100);
                        $__sizeValue = max($__fontMin, min($__fontMax, $__sizeValue));
                    @endphp
                    <div class="theme-size-row">
                        <div class="theme-size-head">
                            <label class="theme-size-label" for="theme-size-{{ $sizeKey }}">{{ $sizeLabel }}</label>
                            <span class="theme-size-value" data-size-value="{{ $sizeKey }}">{{ $__sizeValue }}%</span>
                        </div>
                        <div class="theme-size-control">
                            <button type="button" class="theme-size-step" data-size-step="{{ $sizeKey }}" data-step="-5" aria-label="Decrease {{ strtolower($sizeLabel) }} font size">&minus;</button>
                            <input
                                id="theme-size-{{ $sizeKey }}"
                                type="range"
                                min="{{ $__fontMin }}"
                                max="{{ $__fontMax }}"
                                step="5"
                                value="{{ $__sizeValue }}"
                                class="theme-size-range"
                                data-size-range="{{ $sizeKey }}"
                                aria-valuetext="{{ $__sizeValue }}%"
                            >
                            <button type="button" class="theme-size-step" data-size-step="{{ $sizeKey }}" data-step="5" aria-label="Increase {{ strtolower($sizeLabel) }} font size">+</button>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="button" class="theme-size-reset" data-size-reset>Reset all</button>
        </div>
    </aside>
</div>

{{-- Theme card behaviour - plain JavaScript, no framework required --}}
<script>
    (function () {
        var panel = document.querySelector('[data-theme-panel]');

        if (!panel) {
            return;
        }

        var STORAGE_KEY = 'uac-theme';
        var ACCENT_KEY = 'uac-accent';
        var SIZE_KEY = 'uac-text-size';
        var DARK_QUERY = '(prefers-color-scheme: dark)';
        var SIZE_STEP = 5;
        var SIZE_DEFAULT = 100;
        var SIZE_MAP = {
            all: '--ui-scale',
            button: '--btn-scale',
            input: '--input-scale',
            table: '--table-scale'
        };
        var SIZE_MIN = Number(panel.dataset.fontMin) || 80;
        var SIZE_MAX = Number(panel.dataset.fontMax) || 150;
        var FORCED_THEME = panel.dataset.forcedTheme || '';
        var SAVE_URL = @json(route('settings.preferences.update'));
        var CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function getStoredTheme() {
            try { return localStorage.getItem(STORAGE_KEY); } catch (error) { return null; }
        }

        function persistTheme(theme) {
            try { localStorage.setItem(STORAGE_KEY, theme); } catch (error) {}
        }

        function systemTheme() {
            return window.matchMedia(DARK_QUERY).matches ? 'dark' : 'light';
        }

        function applyTheme(theme) {
            document.documentElement.classList.toggle('dark', theme === 'dark');
        }

        function clampSize(value) {
            var number = Number(value);

            if (!isFinite(number)) {
                return SIZE_DEFAULT;
            }

            number = Math.round(number / SIZE_STEP) * SIZE_STEP;

            return Math.min(SIZE_MAX, Math.max(SIZE_MIN, number));
        }

        function getStoredSizes() {
            var stored = {};

            try {
                stored = JSON.parse(localStorage.getItem(SIZE_KEY) || '{}') || {};
            } catch (error) {
                stored = {};
            }

            var sizes = {};

            Object.keys(SIZE_MAP).forEach(function (key) {
                sizes[key] = clampSize(stored[key] === undefined ? SIZE_DEFAULT : stored[key]);
            });

            return sizes;
        }

        function persistSizes(sizes) {
            try { localStorage.setItem(SIZE_KEY, JSON.stringify(sizes)); } catch (error) {}
        }

        function applySizes(sizes) {
            Object.keys(SIZE_MAP).forEach(function (key) {
                document.documentElement.style.setProperty(SIZE_MAP[key], String(sizes[key] / 100));
            });
        }

        var sizes = getStoredSizes();
        sizes = Object.keys(SIZE_MAP).reduce(function (result, key) {
            result[key] = clampSize(sizes[key]);
            return result;
        }, {});

        if (FORCED_THEME) {
            applyTheme(FORCED_THEME);
            persistTheme(FORCED_THEME);
        } else if (!getStoredTheme()) {
            applyTheme(systemTheme());
        }
        applySizes(sizes);

        var handle = panel.querySelector('[data-theme-handle]');
        var body = panel.querySelector('[data-theme-body]');
        var toggle = panel.querySelector('[data-theme-toggle]');
        var toggleLabel = panel.querySelector('[data-theme-toggle-label]');
        var accentGroup = panel.querySelector('[data-accent-group]');
        var accentButtons = accentGroup
            ? Array.prototype.slice.call(accentGroup.querySelectorAll('[data-accent-option]'))
            : [];
        var accentOrder = accentButtons.map(function (button) {
            return button.getAttribute('data-accent-option');
        });
        var sizeGroup = panel.querySelector('[data-size-group]');
        var sizeReset = panel.querySelector('[data-size-reset]');
        var sizeRanges = {};
        var sizeValues = {};
        var saveTimer = null;
        var pendingPayload = {};

        function currentTheme() {
            return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        }

        function currentAccent() {
            var active = document.documentElement.getAttribute('data-accent');

            return accentOrder.indexOf(active) === -1 ? (accentOrder[0] || 'default') : active;
        }

        function updateToggle() {
            if (FORCED_THEME) {
                toggleLabel.textContent = FORCED_THEME.charAt(0).toUpperCase() + FORCED_THEME.slice(1) + ' mode (locked)';
                return;
            }

            var target = currentTheme() === 'dark' ? 'light' : 'dark';
            var label = target + ' mode';

            toggleLabel.textContent = label;
            toggle.setAttribute('aria-label', label);
        }

        function syncAccent() {
            var active = currentAccent();

            accentButtons.forEach(function (button) {
                var isActive = button.getAttribute('data-accent-option') === active;

                button.setAttribute('aria-checked', String(isActive));
                button.tabIndex = isActive && panel.classList.contains('is-open') ? 0 : -1;
            });
        }

        function queueSave(payload) {
            pendingPayload = Object.assign({}, pendingPayload, payload);

            if (saveTimer) {
                clearTimeout(saveTimer);
            }

            saveTimer = setTimeout(function () {
                var payloadToSend = pendingPayload;
                pendingPayload = {};

                fetch(SAVE_URL, {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF
                    },
                    body: JSON.stringify(payloadToSend)
                }).then(function (response) {
                    if (!response.ok) {
                        return null;
                    }

                    return response.json();
                }).then(function (data) {
                    if (!data || !data.preferences) {
                        return;
                    }

                    var serverPrefs = data.preferences;
                    var serverTheme = serverPrefs.theme === 'system' ? systemTheme() : serverPrefs.theme;
                    if (serverTheme === 'dark' || serverTheme === 'light') {
                        applyTheme(serverTheme);
                        persistTheme(serverTheme);
                        updateToggle();
                    }

                    if (serverPrefs.accent) {
                        document.documentElement.setAttribute('data-accent', serverPrefs.accent);
                        try { localStorage.setItem(ACCENT_KEY, serverPrefs.accent); } catch (error) {}
                        syncAccent();
                    }

                    if (serverPrefs.text_sizes) {
                        Object.keys(SIZE_MAP).forEach(function (key) {
                            if (serverPrefs.text_sizes[key] !== undefined) {
                                sizes[key] = clampSize(serverPrefs.text_sizes[key]);
                            }
                        });
                        applySizes(sizes);
                        persistSizes(sizes);
                        syncSizes();
                    }
                }).catch(function () {});
            }, 500);
        }

        function setAccent(accent) {
            document.documentElement.setAttribute('data-accent', accent);
            try { localStorage.setItem(ACCENT_KEY, accent); } catch (error) {}
            syncAccent();
            queueSave({ accent: accent });
        }

        function syncSizes() {
            Object.keys(SIZE_MAP).forEach(function (key) {
                var value = sizes[key];

                if (sizeRanges[key]) {
                    sizeRanges[key].value = String(value);
                    sizeRanges[key].setAttribute('aria-valuetext', value + '%');
                }

                if (sizeValues[key]) {
                    sizeValues[key].textContent = value + '%';
                }
            });
        }

        function setSize(key, value) {
            if (!SIZE_MAP.hasOwnProperty(key)) {
                return;
            }

            sizes[key] = clampSize(value);
            applySizes(sizes);
            persistSizes(sizes);
            syncSizes();
            queueSave({ text_sizes: Object.assign({}, sizes) });
        }

        function resetSizes() {
            Object.keys(SIZE_MAP).forEach(function (key) {
                sizes[key] = clampSize(SIZE_DEFAULT);
            });

            applySizes(sizes);
            persistSizes(sizes);
            syncSizes();
            queueSave({ text_sizes: Object.assign({}, sizes) });
        }

        function setPanelOpen(isOpen, shouldFocus) {
            if (shouldFocus === undefined) {
                shouldFocus = true;
            }

            panel.classList.toggle('is-open', isOpen);
            handle.setAttribute('aria-expanded', String(isOpen));
            handle.setAttribute('aria-label', isOpen ? 'Close theme panel' : 'Open theme panel');
            body.setAttribute('aria-hidden', String(!isOpen));
            toggle.tabIndex = isOpen ? 0 : -1;
            syncAccent();

            if (!shouldFocus) {
                return;
            }

            if (isOpen) {
                toggle.focus();
                return;
            }

            handle.focus();
        }

        function toggleTheme() {
            if (FORCED_THEME) {
                return;
            }

            var next = currentTheme() === 'dark' ? 'light' : 'dark';
            applyTheme(next);
            persistTheme(next);
            updateToggle();
            queueSave({ theme: next });
        }

        setPanelOpen(false, false);

        if (toggle) {
            toggle.addEventListener('click', toggleTheme);
        }

        if (accentGroup) {
            accentGroup.addEventListener('click', function (event) {
                var button = event.target.closest('[data-accent-option]');

                if (button) {
                    setAccent(button.getAttribute('data-accent-option'));
                }
            });

            accentGroup.addEventListener('keydown', function (event) {
                var index = accentOrder.indexOf(currentAccent());
                var next;

                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                    next = (index + 1) % accentOrder.length;
                } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                    next = (index - 1 + accentOrder.length) % accentOrder.length;
                } else if (event.key === 'Home') {
                    next = 0;
                } else if (event.key === 'End') {
                    next = accentOrder.length - 1;
                } else {
                    return;
                }

                event.preventDefault();
                setAccent(accentOrder[next]);

                if (accentButtons[next]) {
                    accentButtons[next].focus();
                }
            });
        }

        if (sizeGroup) {
            Array.prototype.forEach.call(sizeGroup.querySelectorAll('[data-size-range]'), function (range) {
                var key = range.getAttribute('data-size-range');

                sizeRanges[key] = range;
                range.addEventListener('input', function () {
                    setSize(key, Number(range.value));
                });
            });

            Array.prototype.forEach.call(sizeGroup.querySelectorAll('[data-size-value]'), function (output) {
                sizeValues[output.getAttribute('data-size-value')] = output;
            });

            sizeGroup.addEventListener('click', function (event) {
                var step = event.target.closest('[data-size-step]');
                var key;

                if (!step) {
                    return;
                }

                key = step.getAttribute('data-size-step');
                setSize(key, sizes[key] + Number(step.getAttribute('data-step')));
            });
        }

        if (sizeReset) {
            sizeReset.addEventListener('click', resetSizes);
        }

        handle.addEventListener('click', function () {
            setPanelOpen(!panel.classList.contains('is-open'));
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && panel.classList.contains('is-open')) {
                setPanelOpen(false);
            }
        });

        var darkQuery = window.matchMedia(DARK_QUERY);

        function onSystemChange(event) {
            if (FORCED_THEME || getStoredTheme()) {
                return;
            }

            applyTheme(event.matches ? 'dark' : 'light');
            updateToggle();
        }

        if (typeof darkQuery.addEventListener === 'function') {
            darkQuery.addEventListener('change', onSystemChange);
        } else if (typeof darkQuery.addListener === 'function') {
            darkQuery.addListener(onSystemChange);
        }

        updateToggle();
        syncAccent();
        syncSizes();
    })();
</script>
@endif

{{-- Floating theme card (light/dark mode, accent colour, text sizes).
     Styles live in resources/css/app.css ("Accent themes", "Text size
     scaling" and "Theme floating card" sections) and are keyed off html.dark,
     html[data-accent] and the --*-scale custom properties on <html>, so this
     component works on any page. Choices are saved in localStorage
     ('uac-theme', 'uac-accent' and 'uac-text-size'). --}}

<div class="theme-panel" data-theme-panel>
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
            <p class="theme-card-hint">
                Switch between light and dark, and pick an accent colour. Your choice is saved locally.
            </p>

            <button type="button" class="theme-mode-button" data-theme-toggle aria-label="Dark mode">
                <svg class="theme-toggle-sun h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" />
                </svg>
                <svg class="theme-toggle-moon h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                </svg>
                <span data-theme-toggle-label>Dark mode</span>
            </button>

            <h3 id="theme-accent-label" class="theme-section-title">Colour</h3>
            <div class="theme-swatch-grid" role="radiogroup" aria-labelledby="theme-accent-label" data-accent-group>
                <button type="button" role="radio" aria-checked="true" tabindex="0" class="theme-swatch" data-accent-option="default" style="--swatch: #4f46e5">
                    <span class="theme-swatch-dot" aria-hidden="true"></span>
                    <span class="theme-swatch-label">Default</span>
                </button>
                <button type="button" role="radio" aria-checked="false" tabindex="-1" class="theme-swatch" data-accent-option="violet" style="--swatch: #7c3aed">
                    <span class="theme-swatch-dot" aria-hidden="true"></span>
                    <span class="theme-swatch-label">Violet</span>
                </button>
                <button type="button" role="radio" aria-checked="false" tabindex="-1" class="theme-swatch" data-accent-option="sky" style="--swatch: #0284c7">
                    <span class="theme-swatch-dot" aria-hidden="true"></span>
                    <span class="theme-swatch-label">Sky</span>
                </button>
                <button type="button" role="radio" aria-checked="false" tabindex="-1" class="theme-swatch" data-accent-option="teal" style="--swatch: #0d9488">
                    <span class="theme-swatch-dot" aria-hidden="true"></span>
                    <span class="theme-swatch-label">Teal</span>
                </button>
                <button type="button" role="radio" aria-checked="false" tabindex="-1" class="theme-swatch" data-accent-option="slate" style="--swatch: #475569">
                    <span class="theme-swatch-dot" aria-hidden="true"></span>
                    <span class="theme-swatch-label">Graphite</span>
                </button>
            </div>

            <h3 id="theme-size-label" class="theme-section-title">Font size</h3>
            <div class="theme-size-list" role="group" aria-labelledby="theme-size-label" data-size-group>
                @foreach ([
                    'all' => 'All',
                    'button' => 'Button',
                    'input' => 'Input fields',
                    'table' => 'Table',
                ] as $sizeKey => $sizeLabel)
                    <div class="theme-size-row">
                        <div class="theme-size-head">
                            <label class="theme-size-label" for="theme-size-{{ $sizeKey }}">{{ $sizeLabel }}</label>
                            <span class="theme-size-value" data-size-value="{{ $sizeKey }}">100%</span>
                        </div>
                        <div class="theme-size-control">
                            <button type="button" class="theme-size-step" data-size-step="{{ $sizeKey }}" data-step="-5" aria-label="Decrease {{ strtolower($sizeLabel) }} font size">&minus;</button>
                            <input
                                id="theme-size-{{ $sizeKey }}"
                                type="range"
                                min="80"
                                max="150"
                                step="5"
                                value="100"
                                class="theme-size-range"
                                data-size-range="{{ $sizeKey }}"
                                aria-valuetext="100%"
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

{{-- Theme card behaviour — plain JavaScript, no framework required --}}
<script>
    (function () {
        var STORAGE_KEY = 'uac-theme';
        var DARK_QUERY = '(prefers-color-scheme: dark)';

        function getStoredTheme() {
            try {
                return localStorage.getItem(STORAGE_KEY);
            } catch (error) {
                return null;
            }
        }

        function persistTheme(theme) {
            try {
                localStorage.setItem(STORAGE_KEY, theme);
            } catch (error) {}
        }

        function systemTheme() {
            return window.matchMedia(DARK_QUERY).matches ? 'dark' : 'light';
        }

        function applyTheme(theme) {
            document.documentElement.classList.toggle('dark', theme === 'dark');
        }

        var ACCENT_KEY = 'uac-accent';
        var ACCENTS = ['default', 'violet', 'sky', 'teal', 'slate'];

        function getStoredAccent() {
            var stored;

            try {
                stored = localStorage.getItem(ACCENT_KEY);
            } catch (error) {
                stored = null;
            }

            return ACCENTS.indexOf(stored) === -1 ? 'default' : stored;
        }

        function persistAccent(accent) {
            try {
                localStorage.setItem(ACCENT_KEY, accent);
            } catch (error) {}
        }

        function applyAccent(accent) {
            document.documentElement.setAttribute('data-accent', accent);
        }

        var SIZE_KEY = 'uac-text-size';
        var SIZE_MIN = 80;
        var SIZE_MAX = 150;
        var SIZE_STEP = 5;
        var SIZE_DEFAULT = 100;
        var SIZE_MAP = {
            all: '--ui-scale',
            button: '--btn-scale',
            input: '--input-scale',
            table: '--table-scale'
        };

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
            var sizes = {};

            try {
                stored = JSON.parse(localStorage.getItem(SIZE_KEY) || '{}') || {};
            } catch (error) {
                stored = {};
            }

            Object.keys(SIZE_MAP).forEach(function (key) {
                sizes[key] = clampSize(stored[key] === undefined ? SIZE_DEFAULT : stored[key]);
            });

            return sizes;
        }

        function persistSizes(sizes) {
            try {
                localStorage.setItem(SIZE_KEY, JSON.stringify(sizes));
            } catch (error) {}
        }

        function applySizes(sizes) {
            Object.keys(SIZE_MAP).forEach(function (key) {
                document.documentElement.style.setProperty(SIZE_MAP[key], String(sizes[key] / 100));
            });
        }

        var sizes = getStoredSizes();

        applyTheme(getStoredTheme() || systemTheme());
        applyAccent(getStoredAccent());
        applySizes(sizes);

        var panel = document.querySelector('[data-theme-panel]');

        if (!panel) {
            return;
        }

        var handle = panel.querySelector('[data-theme-handle]');
        var body = panel.querySelector('[data-theme-body]');
        var toggle = panel.querySelector('[data-theme-toggle]');
        var toggleLabel = panel.querySelector('[data-theme-toggle-label]');
        var accentGroup = panel.querySelector('[data-accent-group]');
        var accentButtons = accentGroup
            ? Array.prototype.slice.call(accentGroup.querySelectorAll('[data-accent-option]'))
            : [];
        var sizeGroup = panel.querySelector('[data-size-group]');
        var sizeReset = panel.querySelector('[data-size-reset]');
        var sizeRanges = {};
        var sizeValues = {};

        function currentTheme() {
            return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        }

        function currentAccent() {
            var active = document.documentElement.getAttribute('data-accent');

            return ACCENTS.indexOf(active) === -1 ? 'default' : active;
        }

        function updateToggle() {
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

        function setAccent(accent) {
            applyAccent(accent);
            persistAccent(accent);
            syncAccent();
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
        }

        function resetSizes() {
            Object.keys(SIZE_MAP).forEach(function (key) {
                sizes[key] = SIZE_DEFAULT;
            });

            applySizes(sizes);
            persistSizes(sizes);
            syncSizes();
        }

        function setPanelOpen(panel, isOpen, shouldFocus) {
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
            var next = currentTheme() === 'dark' ? 'light' : 'dark';

            applyTheme(next);
            persistTheme(next);
            updateToggle();
        }

        setPanelOpen(panel, false, false);
        toggle.addEventListener('click', toggleTheme);

        if (accentGroup) {
            accentGroup.addEventListener('click', function (event) {
                var button = event.target.closest('[data-accent-option]');

                if (button) {
                    setAccent(button.getAttribute('data-accent-option'));
                }
            });

            accentGroup.addEventListener('keydown', function (event) {
                var index = ACCENTS.indexOf(currentAccent());
                var next;

                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                    next = (index + 1) % ACCENTS.length;
                } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                    next = (index - 1 + ACCENTS.length) % ACCENTS.length;
                } else if (event.key === 'Home') {
                    next = 0;
                } else if (event.key === 'End') {
                    next = ACCENTS.length - 1;
                } else {
                    return;
                }

                event.preventDefault();
                setAccent(ACCENTS[next]);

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
            setPanelOpen(panel, !panel.classList.contains('is-open'));
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && panel.classList.contains('is-open')) {
                setPanelOpen(panel, false);
            }
        });

        var darkQuery = window.matchMedia(DARK_QUERY);

        function onSystemChange(event) {
            if (getStoredTheme()) {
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

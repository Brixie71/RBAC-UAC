{{-- Apply the server or stored (system) theme, accent and text sizes before first paint. --}}
@php
    $__serverPrefs = is_array($themePreferences ?? null) ? $themePreferences : (array) config('theme.preferences.defaults', []);
    $__serverAuthoritative = auth()->check();
    $__bootPayload = [
        'authoritative' => $__serverAuthoritative,
        'preferences' => [
            'theme' => $__serverPrefs['theme'] ?? 'system',
            'accent' => $__serverPrefs['accent'] ?? 'default',
            'text_sizes' => $__serverPrefs['text_sizes'] ?? ['all' => 100, 'button' => 100, 'input' => 100, 'table' => 100],
            'density' => $__serverPrefs['density'] ?? 'comfortable',
            'font_family' => $__serverPrefs['font_family'] ?? 'sans',
            'reduce_motion' => (bool) ($__serverPrefs['reduce_motion'] ?? false),
            'high_contrast' => (bool) ($__serverPrefs['high_contrast'] ?? false),
        ],
    ];
@endphp
<script>
    (function () {
        var server = @json($__bootPayload);
        var root = document.documentElement;
        var theme;
        var accent;
        var sizes;
        var allowStored = !server.authoritative;

        if (allowStored) {
            try {
                theme = localStorage.getItem('uac-theme');
            } catch (error) {}
        }

        if (!theme) {
            theme = server.preferences.theme || 'system';
        }

        if (theme === 'system') {
            theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }

        theme = theme === 'dark' ? 'dark' : 'light';
        root.classList.toggle('dark', theme === 'dark');

        if (allowStored) {
            try {
                accent = localStorage.getItem('uac-accent');
            } catch (error) {}
        }

        accent = accent || server.preferences.accent || 'default';
        root.setAttribute('data-accent', accent);

        if (allowStored) {
            try {
                sizes = JSON.parse(localStorage.getItem('uac-text-size') || 'null');
            } catch (error) {}
        }

        if (!sizes || typeof sizes !== 'object') {
            sizes = server.preferences.text_sizes || {};
        }

        var sizeMap = {
            all: '--ui-scale',
            button: '--btn-scale',
            input: '--input-scale',
            table: '--table-scale'
        };

        Object.keys(sizeMap).forEach(function (key) {
            var value = Number(sizes[key]);

            if (!isFinite(value)) {
                value = 100;
            }

            value = Math.max(50, Math.min(200, value));
            root.style.setProperty(sizeMap[key], String(value / 100));
            sizes[key] = value;
        });

        root.setAttribute('data-density', server.preferences.density || 'comfortable');
        root.setAttribute('data-font', server.preferences.font_family || 'sans');
        root.setAttribute('data-reduce-motion', server.preferences.reduce_motion ? 'true' : 'false');
        root.setAttribute('data-high-contrast', server.preferences.high_contrast ? 'true' : 'false');

        if (server.authoritative) {
            try {
                localStorage.setItem('uac-theme', theme);
                localStorage.setItem('uac-accent', accent);
                localStorage.setItem('uac-text-size', JSON.stringify(sizes));
            } catch (error) {}
        }
    })();
</script>

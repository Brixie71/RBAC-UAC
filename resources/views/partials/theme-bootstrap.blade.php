{{-- Apply the saved (or system) theme, accent and text sizes before first paint. --}}
<script>
    (function () {
        var theme;
        try {
            theme = localStorage.getItem('uac-theme');
        } catch (error) {}

        if (!theme && window.matchMedia) {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }

        theme = theme === 'dark' ? 'dark' : 'light';

        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
        }

        try {
            var accent = localStorage.getItem('uac-accent');

            if (accent) {
                document.documentElement.setAttribute('data-accent', accent);
            }
        } catch (error) {}

        try {
            var sizes = JSON.parse(localStorage.getItem('uac-text-size') || '{}');
            var sizeMap = {
                all: '--ui-scale',
                button: '--btn-scale',
                input: '--input-scale',
                table: '--table-scale'
            };

            Object.keys(sizeMap).forEach(function (key) {
                var value = Number(sizes[key]);

                if (isFinite(value) && value >= 50) {
                    document.documentElement.style.setProperty(sizeMap[key], Math.min(value, 200) / 100);
                }
            });
        } catch (error) {}
    })();
</script>

<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - KapanMain' : 'KapanMain' }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

<script>
    (function () {
        var theme = localStorage.getItem('kapanmain_theme') || 'terang';
        if (!['terang', 'gelap', 'sistem'].includes(theme)) {
            theme = 'terang';
        }

        document.documentElement.setAttribute('data-theme', theme);
        if (theme === 'gelap') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        localStorage.setItem('kapanmain_theme', theme);
        localStorage.setItem('flux.appearance', theme === 'gelap' ? 'dark' : 'light');

        window.__setTheme = function (newTheme) {
            if (!['terang', 'gelap', 'sistem'].includes(newTheme)) {
                newTheme = 'terang';
            }

            localStorage.setItem('kapanmain_theme', newTheme);
            localStorage.setItem('flux.appearance', newTheme === 'gelap' ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', newTheme);

            if (newTheme === 'gelap') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }

            window.dispatchEvent(new CustomEvent('kapanmain-theme-changed', { detail: { theme: newTheme } }));

            if (window.$flux) {
                window.$flux.appearance = newTheme === 'gelap' ? 'dark' : 'light';
                window.$flux.dark = (newTheme === 'gelap');
            }
        };

        window.Flux = window.Flux || {};
        window.Flux.applyAppearance = function (appearance) {
            if (appearance === 'dark') {
                window.__setTheme('gelap');
            } else if (appearance === 'system') {
                window.__setTheme('sistem');
            } else {
                window.__setTheme('terang');
            }
        };

        document.addEventListener('livewire:navigated', function () {
            var currentTheme = localStorage.getItem('kapanmain_theme') || 'terang';
            document.documentElement.setAttribute('data-theme', currentTheme);
            if (currentTheme === 'gelap') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        });
    })();
</script>

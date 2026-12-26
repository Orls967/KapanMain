<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - KapanMain' : 'KapanMain' }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

{{-- Dijalankan sebelum CSS dimuat supaya halaman langsung tampil dengan tema pilihan. --}}
<script>
    (function () {
        function savedTheme() {
            var theme = localStorage.getItem('kapanmain_theme');

            return ['terang', 'gelap', 'sistem'].includes(theme) ? theme : 'terang';
        }

        function applyTheme(theme) {
            var root = document.documentElement;

            root.setAttribute('data-theme', theme);
            root.classList.toggle('dark', theme === 'gelap');
            root.style.colorScheme = theme === 'gelap' ? 'dark' : 'light';
        }

        function saveTheme(theme) {
            localStorage.setItem('kapanmain_theme', theme);
            localStorage.setItem('flux.appearance', theme === 'gelap' ? 'dark' : 'light');
        }

        applyTheme(savedTheme());
        saveTheme(savedTheme());

        window.__setTheme = function (newTheme) {
            if (!['terang', 'gelap', 'sistem'].includes(newTheme)) {
                newTheme = 'terang';
            }

            saveTheme(newTheme);
            applyTheme(newTheme);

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

        // Livewire menghapus atribut <html> saat berpindah halaman, jadi tema dipasang lagi tepat saat halaman ditukar.
        document.addEventListener('livewire:navigating', function (event) {
            event.detail.onSwap(function () {
                applyTheme(savedTheme());
            });
        });

        document.addEventListener('livewire:navigated', function () {
            applyTheme(savedTheme());
        });
    })();
</script>

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])

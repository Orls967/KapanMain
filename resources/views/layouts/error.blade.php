@props([
    'code',
    'title',
    'message',
])

{{-- Tidak memakai data pengguna, database, atau Alpine agar tetap tampil saat aplikasi bermasalah. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-page text-ink antialiased">
        <header class="border-b bg-navbar">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="text-xl font-bold tracking-tight text-white hover:text-white">KapanMain</a>

                <button
                    type="button"
                    id="error-theme-toggle"
                    class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg text-white/90 transition-colors hover:bg-white/10 hover:text-white"
                >
                    <span data-theme-icon="terang"><flux:icon icon="sun" class="size-5 text-white" /></span>
                    <span data-theme-icon="gelap" hidden><flux:icon icon="moon" class="size-5 text-white" /></span>
                    <span data-theme-icon="sistem" hidden><flux:icon icon="computer-desktop" class="size-5 text-white" /></span>
                </button>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
            <div class="w-full max-w-md rounded-xl border border-line bg-card p-6 text-center shadow-none sm:p-8">
                <p class="text-5xl font-bold text-brand">{{ $code }}</p>
                <h1 class="mt-4 text-xl font-bold text-ink">{{ $title }}</h1>
                <p class="mt-2 text-sm text-muted">{{ $message }}</p>

                <a
                    href="{{ url('/') }}"
                    class="mt-6 inline-flex items-center justify-center rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-brand-hover"
                >
                    {{ __('Kembali ke beranda') }}
                </a>
            </div>
        </main>

        <script>
            (function () {
                var themes = {
                    terang: { next: 'gelap', label: 'Tema Terang' },
                    gelap: { next: 'sistem', label: 'Tema Gelap' },
                    sistem: { next: 'terang', label: 'Tema Sistem' },
                };
                var button = document.getElementById('error-theme-toggle');

                function currentTheme() {
                    return document.documentElement.getAttribute('data-theme');
                }

                function render() {
                    button.querySelectorAll('[data-theme-icon]').forEach(function (icon) {
                        icon.hidden = icon.dataset.themeIcon !== currentTheme();
                    });
                    button.title = themes[currentTheme()].label;
                    button.setAttribute('aria-label', themes[currentTheme()].label);
                }

                button.addEventListener('click', function () {
                    window.__setTheme(themes[currentTheme()].next);
                    render();
                });

                render();
            })();
        </script>
    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="relative min-h-screen bg-auth-field text-ink antialiased flex flex-col justify-between overflow-x-hidden">
        <!-- Lapisan Garis Lapangan SVG (disembunyikan pada layar < 640px) -->
        <svg
            class="pointer-events-none absolute inset-0 hidden h-full w-full sm:block"
            viewBox="0 0 1200 800"
            preserveAspectRatio="xMidYMid slice"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <!-- Garis batas luar lapangan -->
            <rect x="40" y="40" width="1120" height="720" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />

            <!-- Garis tengah -->
            <line x1="600" y1="40" x2="600" y2="760" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />

            <!-- Lingkaran tengah dan titik tengah -->
            <circle cx="600" cy="400" r="110" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />
            <circle cx="600" cy="400" r="4" fill="#FFFFFF" fill-opacity="0.15" class="auth-dot" />

            <!-- Kotak penalti kiri -->
            <rect x="40" y="220" width="180" height="360" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />
            <rect x="40" y="310" width="70" height="180" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />
            <circle cx="150" cy="400" r="3" fill="#FFFFFF" fill-opacity="0.15" class="auth-dot" />
            <path d="M 220 340 A 100 100 0 0 1 220 460" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />

            <!-- Kotak penalti kanan -->
            <rect x="980" y="220" width="180" height="360" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />
            <rect x="1090" y="310" width="70" height="180" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />
            <circle cx="1050" cy="400" r="3" fill="#FFFFFF" fill-opacity="0.15" class="auth-dot" />
            <path d="M 980 340 A 100 100 0 0 0 980 460" stroke="#FFFFFF" stroke-width="2" stroke-opacity="0.15" class="auth-line" />
        </svg>

        <!-- Elemen atas: Logo teks KapanMain putih di kiri dan tombol tema di kanan, langsung di atas latar -->
        <header class="relative z-10 w-full px-6 py-6 sm:px-10 sm:py-8 flex items-center justify-between">
            <a href="{{ route('home') }}" class="text-xl sm:text-2xl font-bold tracking-tight text-white hover:text-white" wire:navigate>
                KapanMain
            </a>
            <x-theme-toggle />
        </header>

        <!-- Area Tengah: Kartu auth ramping di tengah layar -->
        <main class="relative z-10 flex flex-1 items-center justify-center px-4 py-4 sm:px-6">
            <div class="auth-card p-6 sm:p-8">
                {{ $slot }}
            </div>
        </main>

        <footer class="relative z-10 h-8 sm:h-12"></footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

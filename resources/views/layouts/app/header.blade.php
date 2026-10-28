<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-page text-ink antialiased">
        <header class="border-b bg-navbar">
            <div class="mx-auto flex h-14 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <!-- Sisi Kiri: Tombol mobile + Logo teks KapanMain -->
                <div class="flex items-center gap-3">
                    @auth
                        <button
                            type="button"
                            class="lg:hidden inline-flex h-9 w-9 items-center justify-center rounded-lg text-white/90 hover:bg-white/10 hover:text-white"
                            x-data
                            x-on:click="$dispatch('toggle-mobile-menu')"
                            aria-label="{{ __('Buka menu navigasi') }}"
                        >
                            <flux:icon icon="bars-2" class="size-5" />
                        </button>
                    @endauth

                    <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="text-xl font-bold tracking-tight text-white hover:text-white" wire:navigate>
                        KapanMain
                    </a>
                </div>

                <!-- Tengah: Menu navigasi sesuai peran (Desktop) -->
                <nav class="hidden lg:flex items-center h-14">
                    @if (auth()->check() && auth()->user()->isRole('customer'))
                        <a
                            href="{{ route('home') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('home', 'venues.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Cari Lapangan') }}
                        </a>
                        <a
                            href="{{ route('customer.bookings.index') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('customer.bookings.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Booking Saya') }}
                        </a>
                    @endif

                    @if (auth()->check() && auth()->user()->isRole('owner'))
                        <a
                            href="{{ route('owner.dashboard') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('owner.dashboard') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Dasbor') }}
                        </a>
                        <a
                            href="{{ route('owner.venues.index') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('owner.venues.*', 'owner.courts.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Lapangan') }}
                        </a>
                        <a
                            href="{{ route('owner.bookings.index') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('owner.bookings.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Booking') }}
                        </a>
                        <a
                            href="{{ route('owner.reports.index') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('owner.reports.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Laporan') }}
                        </a>
                    @endif

                    @if (auth()->check() && auth()->user()->isRole('admin'))
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('admin.dashboard') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Dasbor') }}
                        </a>
                        <a
                            href="{{ route('admin.venues.index') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('admin.venues.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Verifikasi Venue') }}
                        </a>
                        <a
                            href="{{ route('admin.users.index') }}"
                            class="h-14 inline-flex items-center px-3.5 text-sm font-medium transition-colors border-b-[3px] {{ request()->routeIs('admin.users.*') ? 'border-[var(--color-active-nav)] text-white font-semibold' : 'border-transparent text-white/80 hover:text-white hover:bg-white/10' }}"
                            wire:navigate
                        >
                            {{ __('Pengguna') }}
                        </a>
                    @endif
                </nav>

                <!-- Kanan: Tombol rotasi mode tema + Menu pengguna / auth -->
                <div class="flex items-center gap-2">
                    <x-theme-toggle />

                    @auth
                        <flux:dropdown position="bottom" align="end">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-white/90 hover:bg-white/10 hover:text-white cursor-pointer"
                                data-test="sidebar-menu-button"
                            >
                                <span>{{ auth()->user()->name }}</span>
                                <flux:icon icon="chevron-down" class="size-4" />
                            </button>

                            <flux:menu>
                                <flux:menu.item :href="route('profile.edit')" icon="user" wire:navigate>
                                    {{ __('Profil') }}
                                </flux:menu.item>

                                <flux:menu.separator />

                                <form method="POST" action="{{ route('logout') }}" class="w-full">
                                    @csrf
                                    <flux:menu.item
                                        as="button"
                                        type="submit"
                                        icon="arrow-right-start-on-rectangle"
                                        class="w-full cursor-pointer text-danger"
                                        data-test="logout-button"
                                    >
                                        {{ __('Keluar') }}
                                    </flux:menu.item>
                                </form>
                            </flux:menu>
                        </flux:dropdown>
                    @else
                        <div class="flex items-center gap-2">
                            <a
                                href="{{ route('login') }}"
                                class="rounded-lg px-3 py-1.5 text-sm font-medium text-white/90 hover:bg-white/10 hover:text-white"
                                wire:navigate
                            >
                                {{ __('Masuk') }}
                            </a>
                            <a
                                href="{{ route('register') }}"
                                class="rounded-lg bg-brand px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-hover"
                                wire:navigate
                            >
                                {{ __('Daftar') }}
                            </a>
                        </div>
                    @endauth
                </div>
            </div>

            <!-- Menu Navigasi Mobile -->
            <div
                x-data="{ open: false }"
                x-on:toggle-mobile-menu.window="open = !open"
                x-show="open"
                x-cloak
                class="lg:hidden border-t border-white/15 bg-navbar px-4 py-3 space-y-1"
            >
                @if (auth()->check() && auth()->user()->isRole('customer'))
                    <a
                        href="{{ route('home') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('home', 'venues.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Cari Lapangan') }}
                    </a>
                    <a
                        href="{{ route('customer.bookings.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('customer.bookings.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Booking Saya') }}
                    </a>
                @endif

                @if (auth()->check() && auth()->user()->isRole('owner'))
                    <a
                        href="{{ route('owner.dashboard') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('owner.dashboard') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Dasbor') }}
                    </a>
                    <a
                        href="{{ route('owner.venues.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('owner.venues.*', 'owner.courts.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Lapangan') }}
                    </a>
                    <a
                        href="{{ route('owner.bookings.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('owner.bookings.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Booking') }}
                    </a>
                    <a
                        href="{{ route('owner.reports.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('owner.reports.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Laporan') }}
                    </a>
                @endif

                @if (auth()->check() && auth()->user()->isRole('admin'))
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.dashboard') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Dasbor') }}
                    </a>
                    <a
                        href="{{ route('admin.venues.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.venues.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Verifikasi Venue') }}
                    </a>
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs('admin.users.*') ? 'bg-white/20 text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        wire:navigate
                    >
                        {{ __('Pengguna') }}
                    </a>
                @endif
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

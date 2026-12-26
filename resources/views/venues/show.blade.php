<x-layouts::app :title="$venue->name . ' - ' . __('Jadwal Lapangan')">
    <div class="flex flex-col gap-6">
        <!-- Header Detail Venue -->
        <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-highlight bg-card p-5 sm:p-6 shadow-none">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline"
                        wire:navigate
                    >
                        &larr; {{ __('Cari Lapangan') }}
                    </a>

                    <h1 class="mt-1.5 text-2xl font-bold text-ink">{{ $venue->name }}</h1>

                    <p class="mt-1 text-sm text-muted">
                        {{ $venue->address }}, {{ $venue->city }}
                        @if ($venue->phone)
                            &middot; {{ $venue->phone }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md border border-line bg-input px-3 py-1 text-xs font-semibold text-ink">
                        {{ __('Jam operasional') }}: {{ sprintf('%02d.00–%02d.00', $venue->open_hour, $venue->close_hour) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Komponen Livewire Grid Slot & Panel Ringkasan -->
        <livewire:venue-booking :venue="$venue" :initial-date="$initialDate" />
    </div>
</x-layouts::app>


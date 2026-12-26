<x-layouts::app :title="__('Cari Lapangan')">
    @php
        $sportLabels = [
            'futsal' => 'Futsal',
            'badminton' => 'Badminton',
            'mini_soccer' => 'Mini soccer',
        ];
    @endphp

    <div class="flex flex-col gap-6">
        <!-- Judul Halaman -->
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-ink">{{ __('Cari Lapangan') }}</h1>
            <p class="text-sm text-muted">
                {{ __('Temukan venue olahraga aktif, pilih lapangan sesuai kebutuhan, dan cek ketersediaan jadwal secara langsung.') }}
            </p>
        </div>

        <!-- Panel Filter Kota dan Jenis Olahraga -->
        <div class="rounded-xl border border-line bg-card p-5 shadow-none">
            <form method="GET" action="{{ route('home') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-5">
                    <flux:field>
                        <flux:label for="filter-city">{{ __('Kota') }}</flux:label>
                        <select
                            id="filter-city"
                            name="city"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                        >
                            <option value="">{{ __('Semua kota') }}</option>
                            @if ($selectedCity !== '' && ! $cities->contains($selectedCity))
                                <option value="{{ $selectedCity }}" selected>{{ $selectedCity }}</option>
                            @endif
                            @foreach ($cities as $cityOption)
                                <option value="{{ $cityOption }}" @selected($selectedCity === $cityOption)>
                                    {{ $cityOption }}
                                </option>
                            @endforeach
                        </select>
                    </flux:field>
                </div>

                <div class="lg:col-span-5">
                    <flux:field>
                        <flux:label for="filter-sport">{{ __('Jenis olahraga') }}</flux:label>
                        <select
                            id="filter-sport"
                            name="sport_type"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                        >
                            <option value="">{{ __('Semua jenis olahraga') }}</option>
                            @foreach ($sportLabels as $sportKey => $sportLabel)
                                <option value="{{ $sportKey }}" @selected($selectedSport === $sportKey)>
                                    {{ $sportLabel }}
                                </option>
                            @endforeach
                        </select>
                    </flux:field>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-2">
                    <flux:button type="submit" variant="primary" class="w-full">
                        {{ __('Cari') }}
                    </flux:button>

                    @if ($selectedCity !== '' || $selectedSport !== '')
                        <flux:button variant="outline" :href="route('home')" wire:navigate>
                            {{ __('Reset') }}
                        </flux:button>
                    @endif
                </div>
            </form>
        </div>

        <!-- Daftar Kartu Venue Aktif -->
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($venues as $venue)
                @php
                    $sportTypes = $venue->courts->pluck('sport_type')->unique()->values();
                    $minPrice = $venue->courts->min('price_per_hour');
                @endphp

                <div class="flex flex-col justify-between rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-highlight bg-card p-5 shadow-none">
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs font-medium text-muted">
                            <span class="inline-flex items-center rounded-md border border-line px-2 py-0.5 text-xs font-semibold text-ink">
                                {{ $venue->city }}
                            </span>
                            <span>
                                {{ sprintf('%02d.00–%02d.00', $venue->open_hour, $venue->close_hour) }}
                            </span>
                        </div>

                        <h2 class="mt-3 text-lg font-bold text-ink">
                            <a href="{{ route('venues.show', $venue) }}" class="hover:underline text-ink" wire:navigate>
                                {{ $venue->name }}
                            </a>
                        </h2>

                        <p class="mt-1 text-sm text-muted">
                            {{ \Illuminate\Support\Str::limit($venue->address, 80) }}, {{ $venue->city }}
                        </p>

                        <!-- Jenis Lapangan Tersedia -->
                        <div class="mt-4">
                            <div class="text-xs font-medium text-muted mb-1.5">{{ __('Jenis lapangan tersedia') }}</div>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse ($sportTypes as $type)
                                    <span class="inline-flex items-center rounded-md border !border-emerald-400 bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-950 dark:!border-positive-line dark:bg-positive-light dark:text-positive-text">
                                        {{ $sportLabels[$type] ?? $type }}
                                    </span>
                                @empty
                                    <span class="text-xs text-muted">{{ __('Belum ada lapangan aktif') }}</span>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4">
                        <div>
                            <div class="text-xs text-muted">{{ __('Harga mulai dari') }}</div>
                            @if ($minPrice !== null)
                                <div class="text-base font-bold text-[#16A34A] dark:text-positive">
                                    Rp {{ number_format($minPrice, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-muted">/ {{ __('jam') }}</span>
                                </div>
                            @else
                                <div class="text-sm font-medium text-muted">{{ __('Belum tersedia') }}</div>
                            @endif
                        </div>

                        <flux:button
                            variant="primary"
                            size="sm"
                            :href="route('venues.show', $venue)"
                            wire:navigate
                        >
                            {{ __('Lihat jadwal') }}
                        </flux:button>
                    </div>
                </div>
            @empty
                <div class="col-span-full rounded-xl border border-line bg-card p-6 shadow-none">
                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-8 text-center">
                        <p class="text-sm font-medium text-ink">
                            {{ __('Belum ada venue olahraga aktif yang sesuai dengan pencarian Anda.') }}
                        </p>
                        @if ($selectedCity !== '' || $selectedSport !== '')
                            <div class="mt-3">
                                <a
                                    href="{{ route('home') }}"
                                    class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                                    wire:navigate
                                >
                                    {{ __('Cari Lapangan') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts::app>


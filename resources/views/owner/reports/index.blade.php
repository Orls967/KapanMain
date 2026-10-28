<x-layouts::app :title="__('Laporan')">
    @php
        $sportLabels = [
            'futsal' => 'Futsal',
            'badminton' => 'Badminton',
            'mini_soccer' => 'Mini soccer',
        ];
        $statusKeys = [
            'menunggu_pembayaran',
            'menunggu_verifikasi',
            'terkonfirmasi',
            'selesai',
            'dibatalkan',
            'kedaluwarsa',
        ];
        $alertError = session('error') ?? $errors->first('end_date') ?? $errors->first('start_date');
    @endphp

    <div class="flex flex-col gap-6">
        <!-- Header & Tombol Unduh CSV -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">{{ __('Laporan pendapatan dan booking') }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ __('Periode laporan:') }} {{ $formattedStartDate }} &ndash; {{ $formattedEndDate }}
                </p>
            </div>

            <div>
                <a
                    href="{{ route('owner.reports.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
                    class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                    data-test="export-csv-button"
                >
                    {{ __('Unduh CSV') }}
                </a>
            </div>
        </div>

        @if ($alertError)
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-red-700 dark:bg-red-950/80 dark:text-red-200">
                {{ $alertError }}
            </div>
        @endif

        <!-- Filter Rentang Tanggal -->
        <div class="rounded-xl border border-line bg-card p-5 shadow-none">
            <form method="GET" action="{{ route('owner.reports.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-4">
                    <flux:field>
                        <flux:label for="start_date">{{ __('Tanggal awal') }}</flux:label>
                        <flux:input
                            id="start_date"
                            name="start_date"
                            type="date"
                            :value="$startDate"
                        />
                        <flux:error name="start_date" />
                    </flux:field>
                </div>

                <div class="lg:col-span-4">
                    <flux:field>
                        <flux:label for="end_date">{{ __('Tanggal akhir') }}</flux:label>
                        <flux:input
                            id="end_date"
                            name="end_date"
                            type="date"
                            :value="$endDate"
                        />
                        <flux:error name="end_date" />
                    </flux:field>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-4">
                    <flux:button type="submit" variant="primary" class="w-full">
                        {{ __('Terapkan filter') }}
                    </flux:button>

                    <flux:button variant="outline" :href="route('owner.reports.index')" wire:navigate>
                        {{ __('Reset') }}
                    </flux:button>
                </div>
            </form>
        </div>

        <!-- Ringkasan Utama -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <!-- Total pendapatan (terkonfirmasi + selesai): Hijau -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#16A34A] dark:!border-l-[#22C55E] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Total pendapatan (terkonfirmasi dan selesai)') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#16A34A] dark:text-[#22C55E]" data-test="report-total-revenue">
                    Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                </div>
            </div>

            <!-- Total booking periode ini: Biru -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Total booking periode ini') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]" data-test="report-total-bookings">
                    {{ $totalBookingsCount }}
                </div>
            </div>

            <!-- Total jam terpakai: Biru -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Total jam terpakai') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]" data-test="report-total-hours">
                    {{ $totalHoursUsed }} {{ __('jam') }}
                </div>
            </div>
        </div>

        <!-- Jumlah Booking per Status -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <h2 class="mb-4 text-lg font-bold text-ink">{{ __('Jumlah booking per status') }}</h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                @foreach ($statusKeys as $statusKey)
                    <div
                        class="flex flex-col justify-between gap-2 rounded-lg border border-line bg-page p-4"
                        data-test="status-count-{{ $statusKey }}"
                    >
                        <div>
                            <x-booking-status-badge :status="$statusKey" />
                        </div>
                        <div class="text-2xl font-bold text-ink">
                            {{ $statusCounts[$statusKey] ?? 0 }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Tabel Rincian per Lapangan -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-ink">{{ __('Rincian per lapangan') }}</h2>
                <span class="text-xs font-medium text-muted">{{ $courtBreakdown->count() }} {{ __('lapangan') }}</span>
            </div>

            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Lapangan') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Venue') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Jumlah booking') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Jam terpakai') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-white">{{ __('Pendapatan') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @forelse ($courtBreakdown as $row)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink">
                                    <div>{{ $row['court_name'] }}</div>
                                    <div class="text-xs font-normal text-muted">
                                        {{ $sportLabels[$row['sport_type']] ?? $row['sport_type'] }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $row['venue_name'] }}
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">
                                    {{ $row['bookings_count'] }}
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">
                                    {{ $row['hours_used'] }} {{ __('jam') }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-[#16A34A] dark:text-[#22C55E]">
                                    Rp {{ number_format($row['revenue'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6">
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-[#22C55E] p-6 text-center">
                                        <p class="mb-3 text-sm font-medium text-ink">
                                            {{ __('Belum ada data lapangan untuk ditampilkan pada laporan ini.') }}
                                        </p>
                                        <a
                                            href="{{ route('owner.venues.index') }}"
                                            class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                                            wire:navigate
                                        >
                                            {{ __('Kelola lapangan') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>


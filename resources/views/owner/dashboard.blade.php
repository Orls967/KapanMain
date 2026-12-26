<x-layouts::app :title="__('Dasbor Pemilik')">
    @php
        $ownerVenueIds = auth()->user()?->venues()->pluck('id') ?? collect();
        $ownerCourtIds = \App\Models\Court::withTrashed()->whereIn('venue_id', $ownerVenueIds)->pluck('id');

        $todayBookingsCount ??= \App\Models\Booking::whereIn('court_id', $ownerCourtIds)
            ->whereDate('booking_date', now()->toDateString())
            ->count();

        $pendingVerificationCount ??= \App\Models\Booking::whereIn('court_id', $ownerCourtIds)
            ->where('status', 'menunggu_verifikasi')
            ->count();

        $activeCourtsCount ??= \App\Models\Court::whereIn('venue_id', $ownerVenueIds)
            ->where('is_active', true)
            ->count();

        $recentBookings ??= \App\Models\Booking::with([
            'customer',
            'court' => fn ($query) => $query->withTrashed()->with('venue'),
        ])
            ->whereIn('court_id', $ownerCourtIds)
            ->latest()
            ->limit(10)
            ->get();
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Dasbor Pemilik') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Ringkasan operasional dan pemesanan lapangan Anda.') }}</p>
        </div>

        <!-- 5 Kartu Angka Beraksen -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
            <!-- Booking hari ini: Biru (jumlah umum) -->
            <div class="lg:col-span-2 rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-highlight bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Booking hari ini') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-highlight">{{ $todayBookingsCount }}</div>
            </div>

            <!-- Menunggu verifikasi DP: Merah (butuh tindakan) -->
            <div class="lg:col-span-2 rounded-xl border border-line border-l-4 !border-l-[#DC2626] dark:!border-l-alert bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Menunggu verifikasi DP') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#DC2626] dark:text-alert">{{ $pendingVerificationCount }}</div>
            </div>

            <!-- Lapangan aktif: Biru (jumlah umum) -->
            <div class="sm:col-span-2 rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-highlight bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Lapangan aktif') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-highlight">{{ $activeCourtsCount }}</div>
            </div>

            <!-- DP diterima: Hijau (uang masuk) -->
            <div class="lg:col-span-3 rounded-xl border border-line border-l-4 !border-l-[#16A34A] dark:!border-l-positive bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('DP diterima bulan ini') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#16A34A] dark:text-positive" data-test="dashboard-dp-received">
                    Rp {{ number_format($monthlyDpReceived, 0, ',', '.') }}
                </div>
            </div>

            <!-- Nilai booking (terkonfirmasi + selesai): Biru -->
            <div class="lg:col-span-3 rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-highlight bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Nilai booking bulan ini') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-highlight" data-test="dashboard-booking-value">
                    Rp {{ number_format($monthlyBookingValue, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Tabel Booking Terbaru -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-ink">{{ __('Booking terbaru') }}</h2>
                <a
                    href="{{ route('owner.bookings.index') }}"
                    class="text-sm font-medium text-brand hover:underline"
                    wire:navigate
                >
                    {{ __('Lihat semua booking') }} &rarr;
                </a>
            </div>

            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Kode') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Lapangan') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Tanggal dan jam') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @forelse ($recentBookings as $booking)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink">
                                    <a
                                        href="{{ route('owner.bookings.show', $booking) }}"
                                        class="text-brand hover:underline"
                                        wire:navigate
                                    >
                                        {{ $booking->code }}
                                    </a>
                                    <div class="mt-0.5 text-xs font-normal text-muted">
                                        {{ $booking->customer?->name }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">{{ $booking->court?->name ?? '-' }}</div>
                                    <div class="text-xs text-muted">{{ $booking->court?->venue?->name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">
                                        {{ $booking->booking_date?->locale('id')->translatedFormat('l, d M Y') }}
                                    </div>
                                    <div class="text-xs text-muted">
                                        {{ sprintf('%02d.00–%02d.00', $booking->start_hour, $booking->end_hour) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-booking-status-badge :status="$booking->status" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if ($booking->status === 'menunggu_verifikasi')
                                            <flux:button
                                                variant="primary"
                                                size="sm"
                                                :href="route('owner.bookings.show', $booking)"
                                                wire:navigate
                                            >
                                                {{ __('Verifikasi') }}
                                            </flux:button>
                                        @endif

                                        <flux:button
                                            variant="outline"
                                            size="sm"
                                            :href="route('owner.bookings.show', $booking)"
                                            wire:navigate
                                        >
                                            {{ __('Detail') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6">
                                    <!-- Keadaan kosong: Kotak garis putus-putus hijau -->
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                                        <p class="text-sm text-ink font-medium">{{ __('Belum ada data booking terbaru.') }}</p>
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

<x-layouts::app :title="__('Kelola Booking')">
    @php
        $statusOptions = [
            'menunggu_pembayaran' => 'Menunggu pembayaran',
            'menunggu_verifikasi' => 'Menunggu verifikasi',
            'terkonfirmasi' => 'Terkonfirmasi',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            'kedaluwarsa' => 'Kedaluwarsa',
        ];
        $sportLabels = [
            'futsal' => 'Futsal',
            'badminton' => 'Badminton',
            'mini_soccer' => 'Mini soccer',
        ];
        $cancellableStatuses = ['menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi'];
        $gridDay = \Illuminate\Support\Carbon::parse($gridDate)->startOfDay();
        $today = now()->startOfDay();
    @endphp

    <div class="flex flex-col gap-6">
        <!-- Header -->
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Kelola booking') }}</h1>
            <p class="mt-1 text-sm text-muted">
                {{ __('Pantau jadwal ketersediaan lapangan dan kelola seluruh pemesanan pada venue milik Anda.') }}
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-positive-line dark:bg-positive-light dark:text-positive-text">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text">
                {{ session('error') }}
            </div>
        @endif

        <!-- Panel Filter Tanggal & Status -->
        <div class="rounded-xl border border-line bg-card p-5 shadow-none">
            <form method="GET" action="{{ route('owner.bookings.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-5">
                    <flux:field>
                        <flux:label for="filter-date">{{ __('Tanggal bermain') }}</flux:label>
                        <flux:input
                            id="filter-date"
                            name="date"
                            type="date"
                            :value="$filterDate"
                        />
                    </flux:field>
                </div>

                <div class="lg:col-span-5">
                    <flux:field>
                        <flux:label for="filter-status">{{ __('Status booking') }}</flux:label>
                        <select
                            id="filter-status"
                            name="status"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                        >
                            <option value="">{{ __('Semua status') }}</option>
                            @foreach ($statusOptions as $statusKey => $statusLabel)
                                <option value="{{ $statusKey }}" @selected($filterStatus === $statusKey)>
                                    {{ $statusLabel }}
                                </option>
                            @endforeach
                        </select>
                    </flux:field>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-2">
                    <flux:button type="submit" variant="primary" class="w-full">
                        {{ __('Filter') }}
                    </flux:button>

                    @if ($filterDate !== '' || $filterStatus !== '')
                        <flux:button variant="outline" :href="route('owner.bookings.index')" wire:navigate>
                            {{ __('Reset') }}
                        </flux:button>
                    @endif
                </div>
            </form>
        </div>

        <!-- Daftar Booking Venue Milik Pemilik -->
        <div class="rounded-xl border border-line bg-card p-4 shadow-none md:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-lg font-bold text-ink">{{ __('Daftar booking venue Anda') }}</h2>
                <span class="text-xs font-medium text-muted">{{ $bookings->count() }} {{ __('booking') }}</span>
            </div>

            <!-- Kartu booking (HP) -->
            <div class="space-y-3 md:hidden" data-test="booking-cards">
                @forelse ($bookings as $booking)
                    <article class="rounded-lg border border-line bg-page p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a
                                href="{{ route('owner.bookings.show', $booking) }}"
                                class="font-semibold text-brand hover:underline"
                                wire:navigate
                            >
                                {{ $booking->code }}
                            </a>
                            <x-booking-status-badge :status="$booking->status" />
                        </div>

                        <div class="mt-3 font-semibold text-ink">{{ $booking->court?->name ?? '-' }}</div>
                        <div class="text-xs text-muted">{{ $booking->court?->venue?->name ?? '-' }}</div>

                        <div class="mt-2 text-ink">
                            {{ $booking->booking_date?->locale('id')->translatedFormat('l, d M Y') }},
                            {{ sprintf('%02d.00–%02d.00', $booking->start_hour, $booking->end_hour) }}
                        </div>
                        <div class="text-xs text-muted">
                            Rp {{ number_format($booking->total_price, 0, ',', '.') }} (DP: Rp {{ number_format($booking->dp_amount, 0, ',', '.') }})
                        </div>

                        <div class="mt-2 text-xs text-muted">
                            {{ $booking->customer?->name ?? '-' }}@if ($booking->customer?->phone), {{ $booking->customer->phone }}@endif
                        </div>

                        <div class="mt-4 flex gap-2">
                            <flux:button
                                variant="outline"
                                size="sm"
                                class="flex-1"
                                :href="route('owner.bookings.show', $booking)"
                                wire:navigate
                            >
                                {{ __('Detail') }}
                            </flux:button>

                            @if (in_array($booking->status, $cancellableStatuses, true))
                                <flux:modal.trigger name="cancel-owner-booking-{{ $booking->id }}">
                                    <flux:button variant="danger" size="sm" class="flex-1">
                                        {{ __('Batalkan') }}
                                    </flux:button>
                                </flux:modal.trigger>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                        <p class="text-sm font-medium text-ink">
                            {{ __('Belum ada data booking yang sesuai dengan filter.') }}
                        </p>
                    </div>
                @endforelse
            </div>

            <!-- Tabel booking (desktop) -->
            <div class="hidden overflow-x-auto rounded-lg border border-line md:block">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Kode') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Pelanggan') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Venue/Lapangan') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Tanggal dan jam') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Total / DP') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-white">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @forelse ($bookings as $booking)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink">
                                    <a
                                        href="{{ route('owner.bookings.show', $booking) }}"
                                        class="text-brand hover:underline"
                                        wire:navigate
                                    >
                                        {{ $booking->code }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">{{ $booking->customer?->name ?? '-' }}</div>
                                    @if ($booking->customer?->phone)
                                        <div class="text-xs text-muted">{{ $booking->customer->phone }}</div>
                                    @endif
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
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</div>
                                    <div class="text-xs text-muted">DP: Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-booking-status-badge :status="$booking->status" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <flux:button
                                            variant="outline"
                                            size="sm"
                                            :href="route('owner.bookings.show', $booking)"
                                            wire:navigate
                                        >
                                            {{ __('Detail') }}
                                        </flux:button>

                                        @if (in_array($booking->status, $cancellableStatuses, true))
                                            <flux:modal.trigger name="cancel-owner-booking-{{ $booking->id }}">
                                                <flux:button variant="danger" size="sm">
                                                    {{ __('Batalkan') }}
                                                </flux:button>
                                            </flux:modal.trigger>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6">
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                                        <p class="text-sm font-medium text-ink">
                                            {{ __('Belum ada data booking yang sesuai dengan filter.') }}
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @foreach ($bookings as $booking)
                @if (in_array($booking->status, $cancellableStatuses, true))
                    <flux:modal name="cancel-owner-booking-{{ $booking->id }}" class="max-w-md text-left">
                        <div class="space-y-4">
                            <div>
                                <h3 class="text-lg font-bold text-ink">{{ __('Konfirmasi pembatalan booking') }}</h3>
                                <p class="mt-2 text-sm text-muted">
                                    {{ __('Apakah Anda yakin ingin membatalkan booking :code? Slot jadwal lapangan akan dilepas kembali.', ['code' => $booking->code]) }}
                                </p>
                            </div>

                            <div class="flex items-center justify-end gap-2">
                                <flux:modal.close>
                                    <flux:button variant="outline" size="sm">
                                        {{ __('Kembali') }}
                                    </flux:button>
                                </flux:modal.close>

                                <form method="POST" action="{{ route('owner.bookings.cancel', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <flux:button type="submit" variant="danger" size="sm">
                                        {{ __('Ya, batalkan') }}
                                    </flux:button>
                                </form>
                            </div>
                        </div>
                    </flux:modal>
                @endif
            @endforeach
        </div>

        <!-- Grid Jadwal Venue Milik Pemilik per Tanggal (Hanya Baca) -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-ink">
                        {{ __('Grid jadwal venue Anda') }} &middot; {{ $formattedGridDate }}
                    </h2>
                    <p class="text-xs text-muted">
                        {{ __('Tampilan hanya baca untuk memantau ketersediaan slot lapangan pada tanggal terpilih.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-ink">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block size-3.5 rounded border slot-cell-available"></span>
                        <span>{{ __('Kosong') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block size-3.5 rounded border slot-cell-occupied"></span>
                        <span>{{ __('Terisi') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block size-3.5 rounded border slot-cell-past"></span>
                        <span>{{ __('Jam lewat') }}</span>
                    </span>
                </div>
            </div>

            @forelse ($venues as $venue)
                @php
                    $hours = $venue->open_hour < $venue->close_hour
                        ? range($venue->open_hour, $venue->close_hour - 1)
                        : [];
                @endphp

                <div class="mb-6 last:mb-0">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-ink">{{ $venue->name }}</h3>
                        <span class="text-xs text-muted">
                            {{ sprintf('%02d.00–%02d.00', $venue->open_hour, $venue->close_hour) }}
                        </span>
                    </div>

                    @if ($venue->courts->isEmpty())
                        <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-4 text-center">
                            <p class="text-xs font-medium text-ink">{{ __('Belum ada lapangan aktif pada venue ini.') }}</p>
                        </div>
                    @else
                        <x-schedule-scroll :first-free-hour="$firstFreeHours[$venue->id] ?? null">
                            <table class="w-full border-collapse text-left text-sm text-ink">
                                <thead class="bg-navbar text-white">
                                    <tr>
                                        <th class="schedule-sticky min-w-[124px] px-3 py-2.5 text-xs font-semibold text-white sm:min-w-[170px] sm:px-4">
                                            {{ __('Lapangan') }}
                                        </th>
                                        @foreach ($hours as $hour)
                                            <th data-hour-column="{{ $hour }}" class="min-w-[68px] px-2 py-2.5 text-center text-xs font-semibold text-white">
                                                {{ sprintf('%02d.00', $hour) }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-card">
                                    @foreach ($venue->courts as $court)
                                        <tr>
                                            <td class="schedule-sticky px-3 py-2.5 align-middle sm:px-4">
                                                <div class="font-semibold text-ink">{{ $court->name }}</div>
                                                <div class="text-xs text-muted">
                                                    {{ $sportLabels[$court->sport_type] ?? $court->sport_type }}
                                                </div>
                                            </td>
                                            @foreach ($hours as $hour)
                                                @php
                                                    $occupiedCode = $occupiedMap[$court->id][$hour] ?? null;
                                                    $isOccupied = $occupiedCode !== null;
                                                    $isPast = ! $isOccupied && ($gridDay->lt($today) || ($gridDay->isSameDay($today) && $hour <= now()->hour));

                                                    if ($isOccupied) {
                                                        $cellClass = 'slot-cell-occupied';
                                                        $cellLabel = __('Terisi');
                                                    } elseif ($isPast) {
                                                        $cellClass = 'slot-cell-past';
                                                        $cellLabel = __('Lewat');
                                                    } else {
                                                        $cellClass = 'slot-cell-available';
                                                        $cellLabel = __('Kosong');
                                                    }
                                                @endphp
                                                <td class="p-1.5 text-center align-middle">
                                                    <div
                                                        class="flex min-w-[60px] flex-col items-center justify-center rounded-md border px-1.5 py-1.5 text-xs {{ $cellClass }}"
                                                    >
                                                        <span class="font-semibold">{{ sprintf('%02d.00', $hour) }}</span>
                                                        <span class="text-[10px] leading-tight">{{ $cellLabel }}</span>
                                                    </div>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-schedule-scroll>
                    @endif
                </div>
            @empty
                <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                    <p class="mb-3 text-sm font-medium text-ink">
                        {{ __('Anda belum memiliki venue untuk menampilkan grid jadwal.') }}
                    </p>
                    <a
                        href="{{ route('owner.venues.create') }}"
                        class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                        wire:navigate
                    >
                        {{ __('Tambah venue') }}
                    </a>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts::app>


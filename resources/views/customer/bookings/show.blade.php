<x-layouts::app :title="__('Detail Booking') . ' - ' . $booking->code">
    @php
        $sportLabels = [
            'futsal' => 'Futsal',
            'badminton' => 'Badminton',
            'mini_soccer' => 'Mini soccer',
        ];
        $venue = $booking->court?->venue;
        $court = $booking->court;
        $durationHours = max(1, (int) $booking->end_hour - (int) $booking->start_hour);
        $canCancel = in_array($booking->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true);
        $alertError = session('error') ?? $errors->first('booking');

        $remainingSeconds = 0;
        if ($booking->status === 'menunggu_pembayaran' && $booking->expires_at) {
            $remainingSeconds = max(0, (int) now()->diffInSeconds($booking->expires_at, false));
        }
        $initialMinutes = intdiv($remainingSeconds, 60);
        $initialSecs = $remainingSeconds % 60;
    @endphp

    <div class="flex flex-col gap-6">
        <!-- Navigasi & Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a
                    href="{{ route('customer.bookings.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline"
                    wire:navigate
                >
                    &larr; {{ __('Kembali ke Booking Saya') }}
                </a>
                <div class="mt-1.5 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-ink">{{ __('Detail booking') }} {{ $booking->code }}</h1>
                    <x-booking-status-badge :status="$booking->status" />
                </div>
            </div>

            @if ($canCancel)
                <div>
                    <flux:modal.trigger name="cancel-booking-detail-{{ $booking->id }}">
                        <flux:button variant="danger" size="sm">
                            {{ __('Batalkan booking') }}
                        </flux:button>
                    </flux:modal.trigger>

                    <flux:modal name="cancel-booking-detail-{{ $booking->id }}" class="max-w-md text-left">
                        <div class="space-y-4">
                            <div>
                                <h3 class="text-lg font-bold text-ink">{{ __('Konfirmasi pembatalan booking') }}</h3>
                                <p class="mt-2 text-sm text-muted">
                                    {{ __('Apakah Anda yakin ingin membatalkan booking :code? Jadwal yang sudah dikunci akan langsung dilepas.', ['code' => $booking->code]) }}
                                </p>
                            </div>

                            <div class="flex items-center justify-end gap-2">
                                <flux:modal.close>
                                    <flux:button variant="outline" size="sm">
                                        {{ __('Kembali') }}
                                    </flux:button>
                                </flux:modal.close>

                                <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <flux:button type="submit" variant="danger" size="sm">
                                        {{ __('Ya, batalkan') }}
                                    </flux:button>
                                </form>
                            </div>
                        </div>
                    </flux:modal>
                </div>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($alertError)
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-red-700 dark:bg-red-950/80 dark:text-red-200">
                {{ $alertError }}
            </div>
        @endif

        <!-- Hitung Mundur Batas Pembayaran DP -->
        @if ($booking->status === 'menunggu_pembayaran' && $booking->expires_at)
            <div
                x-data="{
                    expiresAtMs: {{ $booking->expires_at->timestamp * 1000 }},
                    remaining: {{ $remainingSeconds }},
                    timer: null,
                    init() {
                        this.updateRemaining();
                        this.timer = setInterval(() => this.updateRemaining(), 1000);
                    },
                    updateRemaining() {
                        const diff = Math.floor((this.expiresAtMs - Date.now()) / 1000);
                        this.remaining = diff > 0 ? diff : 0;
                    },
                    formattedTime() {
                        const m = String(Math.floor(this.remaining / 60)).padStart(2, '0');
                        const s = String(this.remaining % 60).padStart(2, '0');
                        return m + ':' + s;
                    }
                }"
                class="rounded-xl border border-line border-l-4 !border-l-[#DC2626] dark:!border-l-[#EF4444] bg-card p-5 shadow-none"
                data-test="payment-countdown"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="text-sm font-bold text-ink">{{ __('Batas waktu pembayaran uang muka (DP)') }}</div>
                        <p class="mt-0.5 text-xs text-muted">
                            {{ __('Unggah bukti pembayaran DP sebelum pukul :time (:date).', [
                                'time' => $booking->expires_at->format('H.i'),
                                'date' => $booking->expires_at->locale('id')->translatedFormat('l, d M Y'),
                            ]) }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium text-muted">{{ __('Sisa waktu') }}:</span>
                        <span
                            x-text="formattedTime()"
                            class="inline-flex items-center rounded-lg border border-red-300 bg-red-50 px-3 py-1.5 font-mono text-lg font-bold text-[#DC2626] dark:border-red-700 dark:bg-red-950/80 dark:text-[#EF4444]"
                        >
                            {{ sprintf('%02d:%02d', $initialMinutes, $initialSecs) }}
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Rincian Booking -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Kiri: Informasi Venue & Jadwal -->
            <div class="lg:col-span-7 rounded-xl border border-line bg-card p-6 shadow-none">
                <h2 class="text-lg font-bold text-ink">{{ __('Informasi jadwal dan lapangan') }}</h2>

                <dl class="mt-4 divide-y divide-line text-sm">
                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="text-muted">{{ __('Kode booking') }}</dt>
                        <dd class="font-bold text-ink">{{ $booking->code }}</dd>
                    </div>

                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="text-muted">{{ __('Status') }}</dt>
                        <dd><x-booking-status-badge :status="$booking->status" /></dd>
                    </div>

                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="text-muted">{{ __('Venue') }}</dt>
                        <dd class="font-semibold text-ink sm:text-right">
                            @if ($venue)
                                <a href="{{ route('venues.show', $venue) }}" class="text-brand hover:underline" wire:navigate>
                                    {{ $venue->name }}
                                </a>
                                <div class="text-xs font-normal text-muted">
                                    {{ $venue->address }}, {{ $venue->city }}
                                </div>
                            @else
                                -
                            @endif
                        </dd>
                    </div>

                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="text-muted">{{ __('Lapangan') }}</dt>
                        <dd class="font-semibold text-ink sm:text-right">
                            {{ $court?->name ?? '-' }}
                            @if ($court)
                                <span class="block text-xs font-normal text-muted">
                                    {{ $sportLabels[$court->sport_type] ?? $court->sport_type }}
                                </span>
                            @endif
                        </dd>
                    </div>

                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="text-muted">{{ __('Tanggal bermain') }}</dt>
                        <dd class="font-medium text-ink">
                            {{ $booking->booking_date?->locale('id')->translatedFormat('l, d M Y') }}
                        </dd>
                    </div>

                    <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                        <dt class="text-muted">{{ __('Jam bermain') }}</dt>
                        <dd class="font-semibold text-ink">
                            {{ sprintf('%02d.00–%02d.00', $booking->start_hour, $booking->end_hour) }}
                            ({{ $durationHours }} {{ __('jam') }})
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Kanan: Rincian Biaya -->
            <div class="lg:col-span-5 rounded-xl border border-line border-t-4 !border-t-[#1D4ED8] dark:!border-t-[#3B82F6] bg-card p-6 shadow-none">
                <h2 class="text-lg font-bold text-ink">{{ __('Rincian biaya') }}</h2>

                <dl class="mt-4 space-y-3 border-t border-line pt-4 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">{{ __('Durasi') }}</dt>
                        <dd class="font-medium text-ink">{{ $durationHours }} {{ __('jam') }}</dd>
                    </div>

                    <div class="flex items-center justify-between">
                        <dt class="text-muted">{{ __('Total harga') }}</dt>
                        <dd class="text-base font-bold text-ink">
                            Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                        </dd>
                    </div>

                    <div class="flex items-center justify-between border-t border-line pt-3">
                        <dt class="font-medium text-muted">{{ __('Uang muka / DP (50%)') }}</dt>
                        <dd class="text-lg font-bold text-[#16A34A] dark:text-[#22C55E]">
                            Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-layouts::app>


<x-layouts::app :title="__('Detail Booking') . ' - ' . $booking->code">
    @php
        $sportLabels = [
            'futsal' => 'Futsal',
            'badminton' => 'Badminton',
            'mini_soccer' => 'Mini soccer',
        ];
        $venue = $booking->court?->venue;
        $court = $booking->court;
        $customer = $booking->customer;
        $durationHours = max(1, (int) $booking->end_hour - (int) $booking->start_hour);
        $canOwnerCancel = in_array($booking->status, ['menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi'], true);
        $alertError = session('error') ?? $errors->first('booking') ?? $errors->first('payment');

        $payments = $booking->payments ?? collect();
        $latestPayment = $payments->first(fn ($payment) => ! $payment->isMidtrans());

        $scheduleEndAt = $booking->booking_date
            ? \Illuminate\Support\Carbon::parse($booking->booking_date->toDateString())->startOfDay()->addHours((int) $booking->end_hour)
            : null;
        $hasSchedulePassed = $scheduleEndAt !== null && now()->gte($scheduleEndAt);
    @endphp

    <div class="flex flex-col gap-6">
        <!-- Navigasi & Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a
                    href="{{ route('owner.bookings.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline"
                    wire:navigate
                >
                    &larr; {{ __('Kembali ke daftar booking') }}
                </a>
                <div class="mt-1.5 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-ink">{{ __('Detail booking') }} {{ $booking->code }}</h1>
                    <x-booking-status-badge :status="$booking->status" />
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($booking->status === 'terkonfirmasi')
                    <form method="POST" action="{{ route('owner.bookings.complete', $booking) }}">
                        @csrf
                        @method('PATCH')
                        <flux:button
                            type="submit"
                            variant="primary"
                            size="sm"
                            :disabled="! $hasSchedulePassed"
                            data-test="complete-booking-button"
                        >
                            {{ __('Tandai selesai') }}
                        </flux:button>
                    </form>
                @endif

                @if ($canOwnerCancel)
                    <flux:modal.trigger name="cancel-owner-booking-detail-{{ $booking->id }}">
                        <flux:button variant="danger" size="sm">
                            {{ __('Batalkan booking') }}
                        </flux:button>
                    </flux:modal.trigger>

                    <flux:modal name="cancel-owner-booking-detail-{{ $booking->id }}" class="max-w-md text-left">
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
            </div>
        </div>

        @if ($booking->status === 'terkonfirmasi' && ! $hasSchedulePassed)
            <div class="rounded-lg border border-line bg-card px-4 py-3 text-xs font-medium text-muted">
                {{ __('Tombol "Tandai selesai" baru aktif setelah tanggal dan jam selesai bermain lewat (:date pukul :hour.00).', [
                    'date' => $booking->booking_date?->locale('id')->translatedFormat('l, d M Y'),
                    'hour' => sprintf('%02d', $booking->end_hour),
                ]) }}
            </div>
        @endif

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-positive-line dark:bg-positive-light dark:text-positive-text">
                {{ session('status') }}
            </div>
        @endif

        @if ($alertError)
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text">
                {{ $alertError }}
            </div>
        @endif

        <x-refund-notice :booking="$booking">
            {{ __('Hubungi pelanggan untuk pengembaliannya.') }}
        </x-refund-notice>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <!-- Kiri: Rincian Pelanggan & Jadwal -->
            <div class="lg:col-span-7 flex flex-col gap-6">
                <div class="rounded-xl border border-line bg-card p-6 shadow-none">
                    <h2 class="text-lg font-bold text-ink">{{ __('Informasi pemesanan') }}</h2>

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
                            <dt class="text-muted">{{ __('Pelanggan') }}</dt>
                            <dd class="font-semibold text-ink sm:text-right">
                                {{ $customer?->name ?? '-' }}
                                @if ($customer?->email)
                                    <div class="text-xs font-normal text-muted">{{ $customer->email }}</div>
                                @endif
                                @if ($customer?->phone)
                                    <div class="text-xs font-normal text-muted">{{ $customer->phone }}</div>
                                @endif
                            </dd>
                        </div>

                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                            <dt class="text-muted">{{ __('Venue') }}</dt>
                            <dd class="font-semibold text-ink sm:text-right">
                                {{ $venue?->name ?? '-' }}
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

                        @if ($booking->status === 'menunggu_pembayaran' && $booking->expires_at)
                            <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between">
                                <dt class="text-muted">{{ __('Batas pembayaran DP') }}</dt>
                                <dd class="font-medium text-danger">
                                    {{ $booking->expires_at->locale('id')->translatedFormat('l, d M Y H.i') }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <!-- Riwayat Pembayaran DP -->
                <div class="rounded-xl border border-line bg-card p-6 shadow-none">
                    <h2 class="text-lg font-bold text-ink">{{ __('Riwayat pembayaran DP') }}</h2>

                    @if ($payments->isEmpty())
                        <div class="mt-4 rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-5 text-center">
                            <p class="text-sm font-medium text-ink">{{ __('Belum ada pembayaran DP dari pelanggan.') }}</p>
                        </div>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($payments as $payment)
                                <div class="flex flex-col gap-2 rounded-lg border border-line bg-page p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-ink">
                                                Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                            </span>
                                            <span class="text-xs text-muted">
                                                &middot; {{ $payment->methodLabel() }}
                                            </span>
                                            <x-payment-status-badge :status="$payment->status" :method="$payment->method" />
                                        </div>
                                        <div class="mt-1 text-xs text-muted">
                                            @if ($payment->paid_at)
                                                {{ __('Dibayar') }}: {{ $payment->paid_at->locale('id')->translatedFormat('l, d M Y H.i') }}
                                            @else
                                                {{ $payment->isMidtrans() ? __('Dibuat') : __('Diunggah') }}: {{ $payment->created_at?->locale('id')->translatedFormat('l, d M Y H.i') }}
                                            @endif
                                            @if ($payment->verified_at)
                                                &middot; {{ __('Diproses') }}: {{ $payment->verified_at->locale('id')->translatedFormat('d M Y H.i') }}
                                            @endif
                                        </div>
                                    </div>

                                    @if ($payment->proof_path)
                                        <div>
                                            <a
                                                href="{{ route('owner.payments.proof', $payment) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="inline-flex items-center justify-center rounded-lg border border-line bg-card px-3 py-1.5 text-xs font-semibold text-brand hover:underline"
                                            >
                                                {{ __('Lihat bukti') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kanan: Rincian Biaya & Verifikasi DP (F11) -->
            <div class="lg:col-span-5 flex flex-col gap-6">
                <div class="rounded-xl border border-line border-t-4 !border-t-[#1D4ED8] dark:!border-t-highlight bg-card p-6 shadow-none">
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
                            <dd class="text-lg font-bold text-[#16A34A] dark:text-positive">
                                Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>
                </div>

                @if ($latestPayment)
                    <div class="rounded-xl border border-line bg-card p-6 shadow-none">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-lg font-bold text-ink">{{ __('Bukti pembayaran terbaru') }}</h2>
                            <x-payment-status-badge :status="$latestPayment->status" />
                        </div>

                        <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">{{ __('Nominal DP') }}</dt>
                                <dd class="font-bold text-ink">Rp {{ number_format($latestPayment->amount, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-muted">{{ __('Metode') }}</dt>
                                <dd class="font-medium text-ink">{{ $latestPayment->methodLabel() }}</dd>
                            </div>
                        </dl>

                        @if ($latestPayment->proof_path)
                            <div class="mt-4">
                                <a
                                    href="{{ route('owner.payments.proof', $latestPayment) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex w-full items-center justify-center rounded-lg border border-line bg-input px-4 py-2 text-sm font-semibold text-brand hover:underline"
                                >
                                    {{ __('Lihat berkas bukti pembayaran') }}
                                </a>
                            </div>
                        @endif

                        @if ($latestPayment->status === 'pending' && $booking->status === 'menunggu_verifikasi')
                            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-line pt-4">
                                <form method="POST" action="{{ route('owner.payments.verify', $latestPayment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#15803D] cursor-pointer"
                                    >
                                        {{ __('Verifikasi') }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('owner.payments.reject', $latestPayment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <flux:button type="submit" variant="danger" class="w-full">
                                        {{ __('Tolak') }}
                                    </flux:button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts::app>

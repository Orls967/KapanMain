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

        $isNotExpired = $booking->expires_at === null || now()->lte($booking->expires_at);
        $canPay = $booking->status === 'menunggu_pembayaran' && $isNotExpired;
        $isConfirmingPayment = $booking->status === 'menunggu_pembayaran' && ! $isNotExpired;

        $remainingSeconds = 0;
        if ($booking->status === 'menunggu_pembayaran' && $booking->expires_at) {
            $remainingSeconds = max(0, (int) now()->diffInSeconds($booking->expires_at, false));
        }
        $initialMinutes = intdiv($remainingSeconds, 60);
        $initialSecs = $remainingSeconds % 60;
        $payments = $booking->payments ?? collect();
        $hasPendingMidtrans = $payments->contains(fn ($payment) => $payment->isMidtrans() && $payment->status === 'pending');
    @endphp

    <div
        class="flex flex-col gap-6"
        @if ($canPay && $booking->expires_at)
            x-data="{
                expiresAtMs: {{ $booking->expires_at->timestamp * 1000 }},
                remaining: {{ $remainingSeconds }},
                expired: false,
                timer: null,
                reloadTimeout: null,
                init() {
                    this.updateRemaining();
                    if (!this.expired) {
                        this.timer = setInterval(() => this.updateRemaining(), 1000);
                    }
                },
                updateRemaining() {
                    const diff = Math.floor((this.expiresAtMs - Date.now()) / 1000);
                    this.remaining = diff > 0 ? diff : 0;
                    if (this.remaining <= 0 && !this.expired) {
                        this.expired = true;
                        if (this.timer) {
                            clearInterval(this.timer);
                            this.timer = null;
                        }
                        this.reloadTimeout = setTimeout(() => {
                            window.location.reload();
                        }, 3000);
                    }
                },
                formattedTime() {
                    const m = String(Math.floor(this.remaining / 60)).padStart(2, '0');
                    const s = String(this.remaining % 60).padStart(2, '0');
                    return m + ':' + s;
                }
            }"
        @endif
    >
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
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-positive-line dark:bg-positive-light dark:text-positive-text">
                {{ session('status') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-lg border border-warn bg-warn-light px-4 py-3 text-sm font-medium text-warn-text" data-test="payment-warning">
                {{ session('warning') }}
            </div>
        @endif

        @if ($alertError)
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text">
                {{ $alertError }}
                @if (session('manual_payment'))
                    <a href="#pembayaran-manual" class="ml-1 font-bold underline">{{ __('Buka Pembayaran manual') }}</a>
                @endif
            </div>
        @endif

        <x-refund-notice :booking="$booking">
            {{ __('Hubungi venue untuk pengembaliannya.') }}
        </x-refund-notice>

        @if ($isConfirmingPayment)
            <div class="rounded-lg border border-line bg-card px-4 py-3 text-sm font-medium text-ink" data-test="payment-confirming">
                {{ __('Batas waktu pembayaran sudah lewat. Status pembayaran Anda masih dipastikan ke Midtrans.') }}
            </div>
        @endif

        <!-- Hitung Mundur Batas Pembayaran DP -->
        @if ($canPay && $booking->expires_at)
            <div
                class="rounded-xl border border-line border-l-4 !border-l-[#DC2626] dark:!border-l-alert bg-card p-5 shadow-none"
                data-test="payment-countdown"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="text-sm font-bold text-ink">{{ __('Batas waktu pembayaran uang muka (DP)') }}</div>
                        <p class="mt-0.5 text-xs text-muted">
                            {{ __('Bayar DP sebesar Rp :dp sebelum pukul :time (:date).', [
                                'dp' => number_format($booking->dp_amount, 0, ',', '.'),
                                'time' => $booking->expires_at->format('H.i'),
                                'date' => $booking->expires_at->locale('id')->translatedFormat('l, d M Y'),
                            ]) }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium text-muted">{{ __('Sisa waktu') }}:</span>
                        <span
                            x-text="formattedTime()"
                            class="inline-flex items-center rounded-lg border border-red-300 bg-red-50 px-3 py-1.5 font-mono text-lg font-bold text-[#DC2626] dark:border-danger-line dark:bg-danger-light dark:text-alert"
                        >
                            {{ sprintf('%02d:%02d', $initialMinutes, $initialSecs) }}
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Rincian Booking & Pembayaran DP -->
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <!-- Kiri: Informasi Venue & Jadwal -->
            <div class="lg:col-span-7 flex flex-col gap-6">
                <div class="rounded-xl border border-line bg-card p-6 shadow-none">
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
                                    @if ($venue->phone)
                                        <div class="text-xs font-normal text-muted">
                                            {{ __('Telepon venue') }}: {{ $venue->phone }}
                                        </div>
                                    @endif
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

                <!-- Riwayat Pembayaran DP -->
                <div class="rounded-xl border border-line bg-card p-6 shadow-none">
                    <h2 class="text-lg font-bold text-ink">{{ __('Riwayat pembayaran DP') }}</h2>

                    @if ($payments->isEmpty())
                        <div class="mt-4 rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-5 text-center">
                            <p class="text-sm font-medium text-ink">{{ __('Belum ada pembayaran DP.') }}</p>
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
                                        </div>
                                    </div>

                                    @if ($payment->proof_path)
                                        <div>
                                            <a
                                                href="{{ route('customer.payments.proof', $payment) }}"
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

            <!-- Kanan: Rincian Biaya, Pembayaran Midtrans & Pembayaran Manual (F10) -->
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

                <!-- Pembayaran DP lewat Midtrans (pilihan utama) -->
                @if ($canPay || $hasPendingMidtrans)
                    <div
                        class="rounded-xl border border-line bg-card p-6 shadow-none"
                        data-test="midtrans-payment"
                    >
                        <h2 class="text-lg font-bold text-ink">{{ __('Bayar DP lewat Midtrans') }}</h2>
                        <p class="mt-1 text-sm text-muted">
                            @if ($canPay)
                                {{ __('Pilih metode bayar di halaman Midtrans. Booking langsung terkonfirmasi setelah pembayaran diterima.') }}
                            @else
                                {{ __('Ada transaksi Midtrans yang statusnya belum pasti. Tekan tombol di bawah untuk memeriksanya lagi.') }}
                            @endif
                        </p>

                        <div class="mt-4 space-y-3">
                            @if ($canPay)
                                <form method="POST" action="{{ route('customer.midtrans.store', $booking) }}" x-show="!expired">
                                    @csrf
                                    <flux:button type="submit" variant="primary" class="w-full" data-test="midtrans-pay-button">
                                        {{ __('Bayar DP dengan Midtrans') }}
                                    </flux:button>
                                </form>
                            @endif

                            @if ($hasPendingMidtrans)
                                <form method="POST" action="{{ route('customer.midtrans.sync', $booking) }}">
                                    @csrf
                                    <flux:button type="submit" variant="outline" class="w-full" data-test="midtrans-sync-button">
                                        {{ __('Cek status pembayaran') }}
                                    </flux:button>
                                </form>
                            @endif
                        </div>

                        @unless (config('services.midtrans.is_production'))
                            <p class="mt-3 text-xs text-muted">{{ __('Mode uji coba, tidak memakai uang asli') }}</p>
                        @endunless
                    </div>
                @endif

                @if ($canPay)
                    <div
                        id="pembayaran-manual"
                        x-show="!expired"
                        class="rounded-xl border border-line bg-card p-6 shadow-none"
                        data-test="payment-upload-form"
                    >
                        <h2 class="text-lg font-bold text-ink">{{ __('Pembayaran manual') }}</h2>

                        <div class="mt-3 rounded-lg border border-line bg-page p-3.5 text-xs text-ink">
                            <p class="font-medium">
                                {{ __('Transfer DP lalu unggah bukti pembayaran. Pemilik venue akan memverifikasinya.') }}
                            </p>
                            @if ($venue?->phone)
                                <p class="mt-1 font-semibold text-brand">
                                    {{ __('Nomor telepon venue') }}: {{ $venue->phone }}
                                </p>
                            @endif
                            <p class="mt-1 text-muted">
                                {{ __('Nominal DP yang harus dibayar') }}:
                                <span class="font-bold text-ink">Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}</span>
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('customer.payments.store', $booking) }}"
                            enctype="multipart/form-data"
                            class="mt-4 space-y-4"
                        >
                            @csrf

                            <flux:field>
                                <flux:label for="payment-method">{{ __('Metode pembayaran') }}</flux:label>
                                @php
                                    $selectedMethod = old('method', 'transfer');
                                @endphp
                                <select
                                    id="payment-method"
                                    name="method"
                                    data-flux-control
                                    class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                                    required
                                >
                                    <option value="transfer" @selected($selectedMethod === 'transfer')>{{ __('Transfer bank') }}</option>
                                    <option value="ewallet" @selected($selectedMethod === 'ewallet')>{{ __('E-wallet') }}</option>
                                </select>
                                <flux:error name="method" />
                            </flux:field>

                            <flux:field>
                                <flux:label for="payment-proof">{{ __('Berkas bukti pembayaran (JPG, PNG, PDF maks. 2 MB)') }}</flux:label>
                                <input
                                    id="payment-proof"
                                    name="proof"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    data-flux-control
                                    class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink file:mr-3 file:rounded-md file:border-0 file:bg-brand file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white"
                                    required
                                />
                                <flux:error name="proof" />
                            </flux:field>

                            <flux:button type="submit" variant="outline" class="w-full">
                                {{ __('Unggah bukti pembayaran') }}
                            </flux:button>
                        </form>
                    </div>

                    <div
                        x-show="expired"
                        x-cloak
                        class="rounded-xl border border-red-300 bg-red-50 p-5 text-sm font-semibold text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text"
                        data-test="payment-expired-message"
                    >
                        {{ __('Waktu pembayaran habis, booking kedaluwarsa') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts::app>

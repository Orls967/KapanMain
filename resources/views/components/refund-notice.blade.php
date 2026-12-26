@props([
    'booking',
])

@php
    $refundDue = $booking->refundDue();
@endphp

@if ($refundDue > 0)
    <div
        class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text"
        data-test="refund-notice"
    >
        <p class="font-bold">{{ __('Perlu pengembalian dana') }}</p>
        <p class="mt-0.5">
            @if (in_array($booking->status, ['dibatalkan', 'kedaluwarsa'], true))
                {{ __('Pembayaran Midtrans sebesar Rp :amount sudah diterima, tetapi booking ini tidak aktif lagi.', ['amount' => number_format($refundDue, 0, ',', '.')]) }}
            @else
                {{ __('DP terbayar lebih dari sekali. Kelebihan yang diterima Rp :amount.', ['amount' => number_format($refundDue, 0, ',', '.')]) }}
            @endif
            {{ $slot }}
        </p>
    </div>
@endif

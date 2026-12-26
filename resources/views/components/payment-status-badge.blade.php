@props([
    'status',
    'method' => null,
])

@php
    $map = [
        'pending' => [
            'label' => $method === 'midtrans' ? 'Menunggu pembayaran' : 'Menunggu verifikasi',
            'class' => 'bg-amber-100 text-amber-950 !border-amber-400 dark:bg-amber-950/80 dark:text-amber-200 dark:!border-amber-700',
        ],
        'verified' => [
            'label' => 'Terverifikasi',
            'class' => 'bg-emerald-100 text-emerald-950 !border-emerald-400 dark:bg-positive-light dark:text-positive-text dark:!border-positive-line',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'class' => 'bg-red-100 text-red-950 !border-red-400 dark:bg-danger-light dark:text-danger-text dark:!border-danger-line',
        ],
        'expired' => [
            'label' => 'Kedaluwarsa',
            'class' => 'bg-rose-100 text-rose-900 !border-rose-400 dark:bg-danger-light dark:text-danger-text dark:!border-danger-line',
        ],
    ];

    $info = $map[$status] ?? [
        'label' => str($status)->headline()->toString(),
        'class' => 'bg-slate-200 text-slate-800 border-slate-300 dark:bg-neutral-badge-light dark:text-neutral-badge-text dark:border-neutral-badge',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium ' . $info['class']]) }}>
    {{ $info['label'] }}
</span>


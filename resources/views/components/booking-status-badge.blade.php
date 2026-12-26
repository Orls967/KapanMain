@props([
    'status',
])

@php
    $map = [
        'menunggu_pembayaran' => [
            'label' => 'Menunggu pembayaran',
            'class' => 'bg-amber-100 text-amber-950 !border-amber-400 dark:bg-amber-950/80 dark:text-amber-200 dark:!border-amber-700',
        ],
        'menunggu_verifikasi' => [
            'label' => 'Menunggu verifikasi',
            'class' => 'bg-blue-100 text-blue-950 !border-blue-400 dark:bg-brand-light dark:text-brand-text dark:!border-brand-line',
        ],
        'terkonfirmasi' => [
            'label' => 'Terkonfirmasi',
            'class' => 'bg-emerald-100 text-emerald-950 !border-emerald-400 dark:bg-positive-light dark:text-positive-text dark:!border-positive-line',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'class' => 'bg-slate-200 text-slate-900 !border-slate-400 dark:bg-neutral-badge-light dark:text-neutral-badge-text dark:!border-neutral-badge',
        ],
        'dibatalkan' => [
            'label' => 'Dibatalkan',
            'class' => 'bg-red-100 text-red-950 !border-red-400 dark:bg-danger-light dark:text-danger-text dark:!border-danger-line',
        ],
        'kedaluwarsa' => [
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

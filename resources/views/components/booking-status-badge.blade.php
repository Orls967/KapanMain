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
            'class' => 'bg-blue-100 text-blue-950 !border-blue-400 dark:bg-blue-950/80 dark:text-blue-200 dark:!border-blue-700',
        ],
        'terkonfirmasi' => [
            'label' => 'Terkonfirmasi',
            'class' => 'bg-emerald-100 text-emerald-950 !border-emerald-400 dark:bg-emerald-950/80 dark:text-emerald-200 dark:!border-emerald-700',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'class' => 'bg-slate-200 text-slate-900 !border-slate-400 dark:bg-slate-800 dark:text-slate-200 dark:!border-slate-600',
        ],
        'dibatalkan' => [
            'label' => 'Dibatalkan',
            'class' => 'bg-red-100 text-red-950 !border-red-400 dark:bg-red-950/80 dark:text-red-200 dark:!border-red-700',
        ],
        'kedaluwarsa' => [
            'label' => 'Kedaluwarsa',
            'class' => 'bg-rose-100 text-rose-900 !border-rose-400 dark:bg-rose-950/80 dark:text-rose-200 dark:!border-rose-700',
        ],
    ];

    $info = $map[$status] ?? [
        'label' => str($status)->headline()->toString(),
        'class' => 'bg-slate-200 text-slate-800 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-600',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium ' . $info['class']]) }}>
    {{ $info['label'] }}
</span>

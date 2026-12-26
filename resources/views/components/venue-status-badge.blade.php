@props([
    'status',
])

@php
    $map = [
        'pending' => [
            'label' => 'Menunggu verifikasi admin',
            'class' => 'bg-amber-100 text-amber-950 !border-amber-400 dark:bg-amber-950/80 dark:text-amber-200 dark:!border-amber-700',
        ],
        'active' => [
            'label' => 'Aktif',
            'class' => 'bg-emerald-100 text-emerald-950 !border-emerald-400 dark:bg-positive-light dark:text-positive-text dark:!border-positive-line',
        ],
        'inactive' => [
            'label' => 'Nonaktif',
            'class' => 'bg-slate-200 text-slate-900 !border-slate-400 dark:bg-neutral-badge-light dark:text-neutral-badge-text dark:!border-neutral-badge',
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


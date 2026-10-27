@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-line bg-field-light px-3.5 py-2.5 text-sm font-medium text-field-text']) }}>
        {{ $status }}
    </div>
@endif

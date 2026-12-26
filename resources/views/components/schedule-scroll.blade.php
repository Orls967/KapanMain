@props([
    'firstFreeHour' => null,
])

{{-- Wadah grid jadwal yang bergeser ke jam kosong pertama saat ditampilkan. --}}
<div
    {{ $attributes->merge(['class' => 'isolate overflow-x-auto rounded-lg border border-line']) }}
    data-first-free-hour="{{ $firstFreeHour }}"
    x-data
    x-init="$nextTick(() => {
        const column = $el.querySelector(`th[data-hour-column='${$el.dataset.firstFreeHour}']`);
        const courtColumn = $el.querySelector('th.schedule-sticky');

        if (column && courtColumn) {
            $el.scrollLeft = column.offsetLeft - courtColumn.offsetWidth;
        }
    })"
>
    {{ $slot }}
</div>

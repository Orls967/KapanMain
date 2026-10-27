<x-layouts::app :title="__('Dasbor')">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Dasbor') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Selamat datang di KapanMain.') }}</p>
        </div>

        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <p class="text-sm text-muted">
                {{ __('Silakan pilih menu di atas untuk mulai mengelola atau memesan lapangan.') }}
            </p>
        </div>
    </div>
</x-layouts::app>

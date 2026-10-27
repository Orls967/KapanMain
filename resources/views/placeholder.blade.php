<x-layouts::app :title="$title ?? ($feature ?? __('Halaman ini sedang disiapkan'))">
    <div class="flex flex-col items-center justify-center py-12 sm:py-20 text-center">
        <div class="w-full max-w-lg rounded-xl border border-line bg-card p-8 sm:p-10 shadow-none text-ink">
            <h1 class="text-2xl font-bold text-ink">
                {{ __('Halaman ini sedang disiapkan') }}
            </h1>

            <p class="mt-3 text-sm text-muted">
                @if (isset($feature))
                    {{ __('Fitur :feature sedang dalam tahap pengembangan dan akan segera hadir.', ['feature' => $feature]) }}
                @else
                    {{ __('Fitur ini sedang dalam tahap pengembangan dan akan segera hadir.') }}
                @endif
            </p>

            <div class="mt-6 flex justify-center">
                <flux:button variant="primary" :href="route('dashboard')" wire:navigate>
                    {{ __('Kembali ke dasbor') }}
                </flux:button>
            </div>
        </div>
    </div>
</x-layouts::app>

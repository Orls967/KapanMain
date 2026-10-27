<x-layouts::app :title="__('Dasbor Pemilik')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <flux:heading size="xl" level="1">{{ __('Dasbor Pemilik') }}</flux:heading>
        <flux:text>{{ __('Selamat datang, :name. Kelola venue, lapangan, dan booking Anda dari sini.', ['name' => auth()->user()->name]) }}</flux:text>
    </div>
</x-layouts::app>

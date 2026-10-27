<x-layouts::app :title="__('Dasbor Admin')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <flux:heading size="xl" level="1">{{ __('Dasbor Admin') }}</flux:heading>
        <flux:text>{{ __('Selamat datang, :name. Kelola venue dan akun platform dari sini.', ['name' => auth()->user()->name]) }}</flux:text>
    </div>
</x-layouts::app>

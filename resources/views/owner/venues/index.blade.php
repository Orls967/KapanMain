<x-layouts::app :title="__('Venue dan Lapangan')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink">{{ __('Venue dan lapangan') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Pilih venue untuk mengelola lapangan atau tambahkan venue baru.') }}</p>
            </div>
            <div>
                <a
                    href="{{ route('owner.venues.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                    wire:navigate
                >
                    {{ __('Tambah venue') }}
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <!-- Kartu Ringkasan Venue -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Total venue') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]">{{ $venues->count() }}</div>
            </div>

            <div class="rounded-xl border border-line border-l-4 !border-l-[#16A34A] dark:!border-l-[#22C55E] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Venue aktif') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#16A34A] dark:text-[#22C55E]">{{ $venues->where('status', 'active')->count() }}</div>
            </div>

            <div class="rounded-xl border border-line border-l-4 !border-l-[#DC2626] dark:!border-l-[#EF4444] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Menunggu verifikasi admin') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#DC2626] dark:text-[#EF4444]">{{ $venues->where('status', 'pending')->count() }}</div>
            </div>
        </div>

        <!-- Daftar Venue -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <h2 class="mb-4 text-lg font-bold text-ink">{{ __('Daftar venue milik Anda') }}</h2>

            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Nama venue') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Kota dan alamat') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Jam operasional') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Jumlah lapangan') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-white">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @forelse ($venues as $venue)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink">
                                    <a
                                        href="{{ route('owner.venues.courts.index', $venue) }}"
                                        class="hover:underline text-brand"
                                        wire:navigate
                                    >
                                        {{ $venue->name }}
                                    </a>
                                    @if ($venue->phone)
                                        <div class="mt-0.5 text-xs font-normal text-muted">{{ $venue->phone }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">{{ $venue->city }}</div>
                                    <div class="text-xs text-muted">{{ $venue->address }}</div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ sprintf('%02d.00–%02d.00', $venue->open_hour, $venue->close_hour) }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $venue->courts_count }} {{ __('lapangan') }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-venue-status-badge :status="$venue->status" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <flux:button
                                            variant="primary"
                                            size="sm"
                                            :href="route('owner.venues.courts.index', $venue)"
                                            wire:navigate
                                        >
                                            {{ __('Kelola lapangan') }}
                                        </flux:button>
                                        <flux:button
                                            variant="outline"
                                            size="sm"
                                            :href="route('owner.venues.edit', $venue)"
                                            wire:navigate
                                        >
                                            {{ __('Ubah venue') }}
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6">
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-[#22C55E] p-6 text-center">
                                        <p class="mb-3 text-sm font-medium text-ink">
                                            {{ __('Anda belum memiliki venue yang terdaftar. Tambahkan venue pertama Anda untuk mulai mengelola lapangan.') }}
                                        </p>
                                        <a
                                            href="{{ route('owner.venues.create') }}"
                                            class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                                            wire:navigate
                                        >
                                            {{ __('Tambah venue') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>


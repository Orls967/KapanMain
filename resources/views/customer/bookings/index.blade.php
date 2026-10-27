<x-layouts::app :title="__('Booking Saya')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ink">{{ __('Booking Saya') }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('Daftar dan riwayat pemesanan lapangan Anda.') }}</p>
            </div>
            <div>
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium text-white bg-[#16A34A] hover:bg-[#15803D] transition-colors"
                    wire:navigate
                >
                    {{ __('Cari Lapangan') }}
                </a>
            </div>
        </div>

        <!-- Tabel Booking -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Kode') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Venue/Lapangan') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Tanggal dan jam') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        <tr>
                            <td colspan="5" class="p-6">
                                <!-- Keadaan kosong: Kotak garis putus-putus hijau dengan tombol aksi hijau -->
                                <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-[#22C55E] p-6 text-center">
                                    <p class="text-sm font-medium text-ink mb-3">{{ __('Belum ada data pemesanan lapangan.') }}</p>
                                    <a
                                        href="{{ route('home') }}"
                                        class="inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium text-white bg-[#16A34A] hover:bg-[#15803D] transition-colors"
                                        wire:navigate
                                    >
                                        {{ __('Cari Lapangan') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>

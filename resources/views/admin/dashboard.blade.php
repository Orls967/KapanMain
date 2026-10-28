<x-layouts::app :title="__('Dasbor Admin')">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Dasbor Admin') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Ringkasan sistem dan verifikasi venue platform.') }}</p>
        </div>

        <!-- 4 Kartu Angka Beraksen -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Venue aktif: Hijau (aktif) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#16A34A] dark:!border-l-[#22C55E] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Venue aktif') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#16A34A] dark:text-[#22C55E]">0</div>
            </div>

            <!-- Venue menunggu verifikasi: Merah (butuh tindakan) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#DC2626] dark:!border-l-[#EF4444] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Venue menunggu verifikasi') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#DC2626] dark:text-[#EF4444]">0</div>
            </div>

            <!-- Pengguna: Biru (jumlah umum) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Pengguna') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]">{{ \App\Models\User::count() }}</div>
            </div>

            <!-- Booking: Biru (jumlah umum) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Booking') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]">0</div>
            </div>
        </div>

        <!-- Tabel Venue Menunggu Verifikasi -->
        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <h2 class="text-lg font-bold text-ink mb-4">{{ __('Venue menunggu verifikasi') }}</h2>

            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Nama venue') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Kota') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Pemilik') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold">{{ __('Tanggal daftar') }}</th>
                            <th class="px-4 py-3 text-white text-xs font-semibold text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        <tr>
                            <td colspan="5" class="p-6">
                                <!-- Keadaan kosong: Kotak garis putus-putus hijau -->
                                <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-[#22C55E] p-6 text-center">
                                    <p class="text-sm text-ink font-medium">{{ __('Belum ada venue yang menunggu verifikasi.') }}</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>

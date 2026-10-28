<x-layouts::app :title="__('Dasbor Admin')">
    @php
        $pendingVenuesCount ??= \App\Models\Venue::where('status', 'pending')->count();
        $activeVenuesCount ??= \App\Models\Venue::where('status', 'active')->count();
        $ownersCount ??= \App\Models\User::where('role', 'owner')->count();
        $customersCount ??= \App\Models\User::where('role', 'customer')->count();
        $monthlyBookingsCount ??= \App\Models\Booking::whereYear('booking_date', now()->year)
            ->whereMonth('booking_date', now()->month)
            ->count();
        $pendingVenues ??= \App\Models\Venue::with('owner')->where('status', 'pending')->latest()->get();
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Dasbor Admin') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Ringkasan sistem dan verifikasi venue platform.') }}</p>
        </div>

        <!-- 5 Kartu Angka Beraksen -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <!-- Venue menunggu verifikasi: Merah (butuh tindakan) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#DC2626] dark:!border-l-[#EF4444] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Venue menunggu verifikasi') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#DC2626] dark:text-[#EF4444]">{{ $pendingVenuesCount }}</div>
            </div>

            <!-- Venue aktif: Hijau (aktif) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#16A34A] dark:!border-l-[#22C55E] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Venue aktif') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#16A34A] dark:text-[#22C55E]">{{ $activeVenuesCount }}</div>
            </div>

            <!-- Pemilik: Biru (jumlah umum) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Pemilik') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]">{{ $ownersCount }}</div>
            </div>

            <!-- Pelanggan: Biru (jumlah umum) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Pelanggan') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]">{{ $customersCount }}</div>
            </div>

            <!-- Booking bulan ini: Biru (jumlah umum) -->
            <div class="rounded-xl border border-line border-l-4 !border-l-[#1D4ED8] dark:!border-l-[#3B82F6] bg-card p-5 shadow-none">
                <div class="text-sm font-medium text-muted">{{ __('Booking bulan ini') }}</div>
                <div class="mt-2 text-3xl font-bold text-[#1D4ED8] dark:text-[#3B82F6]">{{ $monthlyBookingsCount }}</div>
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
                        @forelse ($pendingVenues as $venue)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink">
                                    {{ $venue->name }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $venue->city }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">{{ $venue->owner?->name }}</div>
                                    <div class="text-xs text-muted">{{ $venue->owner?->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $venue->created_at?->locale('id')->translatedFormat('l, d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <flux:button
                                        variant="primary"
                                        size="sm"
                                        :href="route('admin.venues.index', ['status' => 'pending'])"
                                        wire:navigate
                                    >
                                        {{ __('Verifikasi') }}
                                    </flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6">
                                    <!-- Keadaan kosong: Kotak garis putus-putus hijau -->
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-[#22C55E] p-6 text-center">
                                        <p class="text-sm text-ink font-medium">{{ __('Belum ada venue yang menunggu verifikasi.') }}</p>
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

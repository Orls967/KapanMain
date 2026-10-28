<x-layouts::app :title="__('Booking Saya')">
    @php
        $bookings ??= collect();
    @endphp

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

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-red-700 dark:bg-red-950/80 dark:text-red-200">
                {{ session('error') }}
            </div>
        @endif

        <!-- Tabel Booking Milik Pelanggan -->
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
                        @forelse ($bookings as $booking)
                            @php
                                $canCancel = in_array($booking->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true);
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-semibold text-ink">
                                    <a
                                        href="{{ route('customer.bookings.show', $booking) }}"
                                        class="text-brand hover:underline"
                                        wire:navigate
                                    >
                                        {{ $booking->code }}
                                    </a>
                                    <div class="mt-0.5 text-xs font-normal text-muted">
                                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-semibold">{{ $booking->court?->venue?->name ?? '-' }}</div>
                                    <div class="text-xs text-muted">{{ $booking->court?->name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    <div class="font-medium">
                                        {{ $booking->booking_date?->locale('id')->translatedFormat('l, d M Y') }}
                                    </div>
                                    <div class="text-xs text-muted">
                                        {{ sprintf('%02d.00–%02d.00', $booking->start_hour, $booking->end_hour) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-booking-status-badge :status="$booking->status" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <flux:button
                                            variant="outline"
                                            size="sm"
                                            :href="route('customer.bookings.show', $booking)"
                                            wire:navigate
                                        >
                                            {{ __('Detail') }}
                                        </flux:button>

                                        @if ($canCancel)
                                            <flux:modal.trigger name="cancel-customer-booking-{{ $booking->id }}">
                                                <flux:button variant="danger" size="sm">
                                                    {{ __('Batalkan') }}
                                                </flux:button>
                                            </flux:modal.trigger>

                                            <flux:modal name="cancel-customer-booking-{{ $booking->id }}" class="max-w-md text-left">
                                                <div class="space-y-4">
                                                    <div>
                                                        <h3 class="text-lg font-bold text-ink">{{ __('Konfirmasi pembatalan booking') }}</h3>
                                                        <p class="mt-2 text-sm text-muted">
                                                            {{ __('Apakah Anda yakin ingin membatalkan booking :code? Jadwal lapangan yang telah dipesan akan dilepas kembali.', ['code' => $booking->code]) }}
                                                        </p>
                                                    </div>

                                                    <div class="flex items-center justify-end gap-2">
                                                        <flux:modal.close>
                                                            <flux:button variant="outline" size="sm">
                                                                {{ __('Kembali') }}
                                                            </flux:button>
                                                        </flux:modal.close>

                                                        <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <flux:button type="submit" variant="danger" size="sm">
                                                                {{ __('Ya, batalkan') }}
                                                            </flux:button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </flux:modal>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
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
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>

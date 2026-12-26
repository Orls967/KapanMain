<x-layouts::app :title="__('Verifikasi Venue')">
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Verifikasi venue') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Daftar seluruh venue di platform beserta status verifikasi dan keaktifannya.') }}</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-positive-line dark:bg-positive-light dark:text-positive-text">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <!-- Filter Status Venue -->
            <div class="mb-5 flex flex-wrap items-center gap-2">
                <flux:button
                    :variant="$activeFilter === null ? 'primary' : 'outline'"
                    size="sm"
                    :href="route('admin.venues.index')"
                    wire:navigate
                >
                    {{ __('Semua') }} ({{ $counts['all'] }})
                </flux:button>

                <flux:button
                    :variant="$activeFilter === 'pending' ? 'primary' : 'outline'"
                    size="sm"
                    :href="route('admin.venues.index', ['status' => 'pending'])"
                    wire:navigate
                >
                    {{ __('Menunggu verifikasi') }} ({{ $counts['pending'] }})
                </flux:button>

                <flux:button
                    :variant="$activeFilter === 'active' ? 'primary' : 'outline'"
                    size="sm"
                    :href="route('admin.venues.index', ['status' => 'active'])"
                    wire:navigate
                >
                    {{ __('Aktif') }} ({{ $counts['active'] }})
                </flux:button>

                <flux:button
                    :variant="$activeFilter === 'inactive' ? 'primary' : 'outline'"
                    size="sm"
                    :href="route('admin.venues.index', ['status' => 'inactive'])"
                    wire:navigate
                >
                    {{ __('Nonaktif') }} ({{ $counts['inactive'] }})
                </flux:button>
            </div>

            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Nama venue') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Pemilik') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Kota') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Tanggal daftar') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Jumlah lapangan') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-white">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @forelse ($venues as $venue)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink">{{ $venue->name }}</div>
                                    <div class="text-xs text-muted">{{ $venue->address }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-ink">{{ $venue->owner?->name }}</div>
                                    <div class="text-xs text-muted">{{ $venue->owner?->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $venue->city }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $venue->created_at?->locale('id')->translatedFormat('l, d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $venue->courts_count }} {{ __('lapangan') }}
                                </td>
                                <td class="px-4 py-3">
                                    <x-venue-status-badge :status="$venue->status" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if ($venue->status !== 'active')
                                            <form method="POST" action="{{ route('admin.venues.status', $venue) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="active">
                                                <button
                                                    type="submit"
                                                    class="inline-flex h-8 items-center justify-center rounded-md bg-[#16A34A] px-3 text-sm font-medium text-white transition-colors hover:bg-[#15803D] cursor-pointer"
                                                >
                                                    {{ __('Aktifkan') }}
                                                </button>
                                            </form>
                                        @endif

                                        @if ($venue->status !== 'inactive')
                                            <form method="POST" action="{{ route('admin.venues.status', $venue) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="inactive">
                                                <flux:button type="submit" variant="danger" size="sm">
                                                    {{ __('Nonaktifkan') }}
                                                </flux:button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6">
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                                        <p class="text-sm font-medium text-ink">
                                            {{ __('Belum ada data venue yang sesuai dengan filter.') }}
                                        </p>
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


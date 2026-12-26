<x-layouts::app :title="__('Kelola Lapangan') . ' - ' . $venue->name">
    @php
        $sportLabels = [
            'futsal' => 'Futsal',
            'badminton' => 'Badminton',
            'mini_soccer' => 'Mini soccer',
        ];
        $alertError = session('error') ?? $errors->first('court');
    @endphp

    <div class="flex flex-col gap-6">
        <!-- Header Venue & Navigasi -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a
                    href="{{ route('owner.venues.index') }}"
                    class="text-sm font-medium text-brand hover:underline"
                    wire:navigate
                >
                    &larr; {{ __('Daftar venue') }}
                </a>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-ink">{{ $venue->name }}</h1>
                    <x-venue-status-badge :status="$venue->status" />
                </div>
                <p class="mt-1 text-sm text-muted">
                    {{ $venue->address }}, {{ $venue->city }}
                    @if ($venue->phone)
                        &middot; {{ $venue->phone }}
                    @endif
                    &middot; {{ __('Jam operasional') }} {{ sprintf('%02d.00–%02d.00', $venue->open_hour, $venue->close_hour) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <flux:button
                    variant="outline"
                    size="sm"
                    :href="route('owner.venues.edit', $venue)"
                    wire:navigate
                >
                    {{ __('Ubah venue') }}
                </flux:button>
                <a
                    href="{{ route('owner.venues.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-[#16A34A] px-3 py-1.5 text-sm font-medium text-white transition-colors hover:bg-[#15803D]"
                    wire:navigate
                >
                    {{ __('Tambah venue') }}
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-positive-line dark:bg-positive-light dark:text-positive-text">
                {{ session('status') }}
            </div>
        @endif

        @if ($alertError)
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text">
                {{ $alertError }}
            </div>
        @endif

        <!-- Tata Letak 08-wf-lapangan: Daftar lapangan di kiri, Form tambah/ubah di kanan pada layar lebar -->
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <!-- Kiri: Daftar Lapangan -->
            <div class="lg:col-span-7 rounded-xl border border-line bg-card p-6 shadow-none">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-ink">{{ __('Daftar lapangan') }}</h2>
                    <span class="text-xs font-medium text-muted">{{ $courts->count() }} {{ __('lapangan') }}</span>
                </div>

                <div class="overflow-x-auto rounded-lg border border-line">
                    <table class="w-full text-left text-sm text-ink">
                        <thead class="bg-navbar text-white">
                            <tr>
                                <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Nama lapangan') }}</th>
                                <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Jenis') }}</th>
                                <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Harga/jam') }}</th>
                                <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-white">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-card">
                            @forelse ($courts as $court)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-ink">
                                        {{ $court->name }}
                                    </td>
                                    <td class="px-4 py-3 text-ink">
                                        {{ $sportLabels[$court->sport_type] ?? $court->sport_type }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-ink">
                                        Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($court->is_active)
                                            <span class="inline-flex items-center rounded-md border !border-emerald-400 bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-950 dark:!border-positive-line dark:bg-positive-light dark:text-positive-text">
                                                {{ __('Aktif') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-md border !border-slate-400 bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-900 dark:!border-neutral-badge dark:bg-neutral-badge-light dark:text-neutral-badge-text">
                                                {{ __('Nonaktif') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <flux:button
                                                variant="outline"
                                                size="sm"
                                                :href="route('owner.courts.edit', $court)"
                                                wire:navigate
                                            >
                                                {{ __('Ubah') }}
                                            </flux:button>

                                            <flux:modal.trigger name="delete-court-{{ $court->id }}">
                                                <flux:button variant="danger" size="sm">
                                                    {{ __('Hapus') }}
                                                </flux:button>
                                            </flux:modal.trigger>
                                        </div>

                                        <flux:modal name="delete-court-{{ $court->id }}" class="max-w-md text-left">
                                            <div class="space-y-4">
                                                <div>
                                                    <h3 class="text-lg font-bold text-ink">{{ __('Konfirmasi hapus lapangan') }}</h3>
                                                    <p class="mt-2 text-sm text-muted">
                                                        {{ __('Apakah Anda yakin ingin menghapus ":name"? Lapangan yang memiliki booking aktif tidak dapat dihapus.', ['name' => $court->name]) }}
                                                    </p>
                                                </div>

                                                <div class="flex items-center justify-end gap-2">
                                                    <flux:modal.close>
                                                        <flux:button variant="outline" size="sm">
                                                            {{ __('Batal') }}
                                                        </flux:button>
                                                    </flux:modal.close>

                                                    <form method="POST" action="{{ route('owner.courts.destroy', $court) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <flux:button type="submit" variant="danger" size="sm">
                                                            {{ __('Ya, hapus') }}
                                                        </flux:button>
                                                    </form>
                                                </div>
                                            </div>
                                        </flux:modal>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-6">
                                        <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                                            <p class="text-sm font-medium text-ink">
                                                {{ __('Belum ada lapangan di venue ini. Gunakan formulir di samping untuk menambahkan lapangan baru.') }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kanan: Form Tambah / Ubah Lapangan -->
            <div class="lg:col-span-5 rounded-xl border border-line bg-card p-6 shadow-none">
                <h2 class="mb-4 text-lg font-bold text-ink">
                    {{ $editingCourt ? __('Ubah lapangan') : __('Tambah lapangan') }}
                </h2>

                <form
                    method="POST"
                    action="{{ $editingCourt ? route('owner.courts.update', $editingCourt) : route('owner.venues.courts.store', $venue) }}"
                    class="space-y-4"
                >
                    @csrf
                    @if ($editingCourt)
                        @method('PUT')
                    @endif

                    <flux:field>
                        <flux:label>{{ __('Nama lapangan') }}</flux:label>
                        <flux:input
                            name="name"
                            type="text"
                            :value="old('name', $editingCourt?->name)"
                            placeholder="Contoh: Lapangan Futsal A"
                            required
                            maxlength="100"
                        />
                        <flux:error name="name" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Jenis olahraga') }}</flux:label>
                        @php
                            $selectedSport = old('sport_type', $editingCourt?->sport_type ?? 'futsal');
                        @endphp
                        <select
                            name="sport_type"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                            required
                        >
                            <option value="futsal" @selected($selectedSport === 'futsal')>{{ __('Futsal') }}</option>
                            <option value="badminton" @selected($selectedSport === 'badminton')>{{ __('Badminton') }}</option>
                            <option value="mini_soccer" @selected($selectedSport === 'mini_soccer')>{{ __('Mini soccer') }}</option>
                        </select>
                        <flux:error name="sport_type" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Harga sewa per jam (Rp)') }}</flux:label>
                        <flux:input
                            name="price_per_hour"
                            type="number"
                            min="1000"
                            max="10000000"
                            step="500"
                            :value="old('price_per_hour', $editingCourt?->price_per_hour)"
                            placeholder="Contoh: 150000"
                            required
                        />
                        <flux:error name="price_per_hour" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Status lapangan') }}</flux:label>
                        @php
                            $selectedActive = (string) old('is_active', $editingCourt !== null ? ($editingCourt->is_active ? '1' : '0') : '1');
                        @endphp
                        <select
                            name="is_active"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                        >
                            <option value="1" @selected($selectedActive === '1')>{{ __('Aktif (bisa dipesan)') }}</option>
                            <option value="0" @selected($selectedActive === '0')>{{ __('Nonaktif (ditutup sementara)') }}</option>
                        </select>
                        <flux:error name="is_active" />
                    </flux:field>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        @if ($editingCourt)
                            <flux:button
                                variant="outline"
                                :href="route('owner.venues.courts.index', $venue)"
                                wire:navigate
                            >
                                {{ __('Batal') }}
                            </flux:button>
                        @endif

                        <flux:button type="submit" variant="primary" class="w-full sm:w-auto">
                            {{ $editingCourt ? __('Simpan perubahan') : __('Simpan lapangan') }}
                        </flux:button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts::app>


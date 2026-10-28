<x-layouts::app :title="__('Tambah Venue')">
    <div class="mx-auto flex max-w-2xl flex-col gap-6">
        <div>
            <a
                href="{{ route('owner.venues.index') }}"
                class="text-sm font-medium text-brand hover:underline"
                wire:navigate
            >
                &larr; {{ __('Kembali ke daftar venue') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold text-ink">{{ __('Tambah venue baru') }}</h1>
            <p class="mt-1 text-sm text-muted">
                {{ __('Venue baru akan berstatus menunggu verifikasi admin sebelum tampil di halaman pencarian pelanggan.') }}
            </p>
        </div>

        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <form method="POST" action="{{ route('owner.venues.store') }}" class="space-y-5">
                @csrf

                <flux:field>
                    <flux:label>{{ __('Nama venue') }}</flux:label>
                    <flux:input
                        name="name"
                        type="text"
                        :value="old('name')"
                        placeholder="Contoh: Borneo Sport Center"
                        required
                        maxlength="100"
                    />
                    <flux:error name="name" />
                </flux:field>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>{{ __('Kota') }}</flux:label>
                        <flux:input
                            name="city"
                            type="text"
                            :value="old('city', 'Banjarmasin')"
                            placeholder="Contoh: Banjarmasin"
                            required
                            maxlength="100"
                        />
                        <flux:error name="city" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Nomor telepon (opsional)') }}</flux:label>
                        <flux:input
                            name="phone"
                            type="text"
                            :value="old('phone')"
                            placeholder="Contoh: 081251000001"
                            maxlength="20"
                        />
                        <flux:error name="phone" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:label>{{ __('Alamat lengkap') }}</flux:label>
                    <flux:input
                        name="address"
                        type="text"
                        :value="old('address')"
                        placeholder="Contoh: Jl. Ahmad Yani Km 5,5, Pemurus Luar"
                        required
                        maxlength="255"
                    />
                    <flux:error name="address" />
                </flux:field>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <flux:field>
                        <flux:label>{{ __('Jam buka') }}</flux:label>
                        <select
                            name="open_hour"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                            required
                        >
                            @for ($hour = 0; $hour <= 23; $hour++)
                                <option value="{{ $hour }}" @selected((int) old('open_hour', 8) === $hour)>
                                    {{ sprintf('%02d.00', $hour) }}
                                </option>
                            @endfor
                        </select>
                        <flux:error name="open_hour" />
                    </flux:field>

                    <flux:field>
                        <flux:label>{{ __('Jam tutup') }}</flux:label>
                        <select
                            name="close_hour"
                            data-flux-control
                            class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                            required
                        >
                            @for ($hour = 1; $hour <= 24; $hour++)
                                <option value="{{ $hour }}" @selected((int) old('close_hour', 23) === $hour)>
                                    {{ sprintf('%02d.00', $hour) }}
                                </option>
                            @endfor
                        </select>
                        <flux:error name="close_hour" />
                    </flux:field>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <flux:button variant="outline" :href="route('owner.venues.index')" wire:navigate>
                        {{ __('Batal') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ __('Simpan venue') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>


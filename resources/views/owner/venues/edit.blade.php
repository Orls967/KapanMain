<x-layouts::app :title="__('Ubah Venue')">
    <div class="mx-auto flex max-w-2xl flex-col gap-6">
        <div>
            <a
                href="{{ route('owner.venues.courts.index', $venue) }}"
                class="text-sm font-medium text-brand hover:underline"
                wire:navigate
            >
                &larr; {{ __('Kembali ke kelola lapangan') }}
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-ink">{{ __('Ubah profil venue') }}</h1>
                <x-venue-status-badge :status="$venue->status" />
            </div>
            <p class="mt-1 text-sm text-muted">
                {{ __('Perbarui informasi nama, lokasi, dan jam operasional venue Anda.') }}
            </p>
        </div>

        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <form method="POST" action="{{ route('owner.venues.update', $venue) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <flux:field>
                    <flux:label>{{ __('Nama venue') }}</flux:label>
                    <flux:input
                        name="name"
                        type="text"
                        :value="old('name', $venue->name)"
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
                            :value="old('city', $venue->city)"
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
                            :value="old('phone', $venue->phone)"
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
                        :value="old('address', $venue->address)"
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
                                <option value="{{ $hour }}" @selected((int) old('open_hour', $venue->open_hour) === $hour)>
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
                                <option value="{{ $hour }}" @selected((int) old('close_hour', $venue->close_hour) === $hour)>
                                    {{ sprintf('%02d.00', $hour) }}
                                </option>
                            @endfor
                        </select>
                        <flux:error name="close_hour" />
                    </flux:field>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <flux:button variant="outline" :href="route('owner.venues.courts.index', $venue)" wire:navigate>
                        {{ __('Batal') }}
                    </flux:button>
                    <flux:button type="submit" variant="primary">
                        {{ __('Simpan perubahan') }}
                    </flux:button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>


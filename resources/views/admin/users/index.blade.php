<x-layouts::app :title="__('Kelola Pengguna')">
    @php
        $roleLabels = [
            'admin' => 'Admin',
            'owner' => 'Pemilik lapangan',
            'customer' => 'Pelanggan',
        ];
        $alertError = session('error') ?? $errors->first('user');
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Kelola pengguna') }}</h1>
            <p class="mt-1 text-sm text-muted">{{ __('Daftar seluruh akun pengguna beserta peran dan status keaktifannya.') }}</p>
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

        <div class="rounded-xl border border-line bg-card p-6 shadow-none">
            <!-- Form Pencarian Nama / Email -->
            <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="w-full sm:max-w-sm">
                    <flux:input
                        name="search"
                        type="text"
                        :value="$search"
                        placeholder="{{ __('Cari nama atau email pengguna...') }}"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <flux:button type="submit" variant="primary">
                        {{ __('Cari') }}
                    </flux:button>
                    @if ($search !== '')
                        <flux:button variant="outline" :href="route('admin.users.index')" wire:navigate>
                            {{ __('Reset') }}
                        </flux:button>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto rounded-lg border border-line">
                <table class="w-full text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Nama lengkap') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Email') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Peran') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-xs font-semibold text-white">{{ __('Tanggal daftar') }}</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-white">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @forelse ($users as $user)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-ink">{{ $user->name }}</div>
                                    @if ($user->phone)
                                        <div class="text-xs text-muted">{{ $user->phone }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $user->email }}
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $roleLabels[$user->role] ?? $user->role }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($user->is_active)
                                        <span class="inline-flex items-center rounded-md border !border-emerald-400 bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-950 dark:!border-positive-line dark:bg-positive-light dark:text-positive-text">
                                            {{ __('Aktif') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border !border-red-400 bg-red-100 px-2 py-0.5 text-xs font-medium text-red-950 dark:!border-danger-line dark:bg-danger-light dark:text-danger-text">
                                            {{ __('Nonaktif') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-ink">
                                    {{ $user->created_at?->locale('id')->translatedFormat('l, d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ((int) $user->id === (int) auth()->id())
                                        <span class="text-xs font-medium text-muted">{{ __('Akun Anda') }}</span>
                                    @elseif (! $user->is_active)
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="1">
                                            <button
                                                type="submit"
                                                class="inline-flex h-8 items-center justify-center rounded-md bg-[#16A34A] px-3 text-sm font-medium text-white transition-colors hover:bg-[#15803D] cursor-pointer"
                                            >
                                                {{ __('Aktifkan') }}
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="0">
                                            <flux:button type="submit" variant="danger" size="sm">
                                                {{ __('Nonaktifkan') }}
                                            </flux:button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6">
                                    <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                                        <p class="text-sm font-medium text-ink">
                                            {{ __('Belum ada data pengguna yang sesuai dengan pencarian.') }}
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


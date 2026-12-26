@php
    $sportLabels = [
        'futsal' => 'Futsal',
        'badminton' => 'Badminton',
        'mini_soccer' => 'Mini soccer',
    ];
    $user = auth()->user();
    $isNonCustomerUser = $user !== null && ! $user->isRole('customer');
@endphp

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <!-- Kiri: Pilihan Tanggal, Keterangan Warna, dan Grid Slot per Lapangan Aktif -->
    <div class="lg:col-span-8 flex flex-col gap-4 rounded-xl border border-line bg-card p-5 sm:p-6 shadow-none">
        <!-- Baris Kontrol Tanggal & Legenda -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between border-b border-line pb-4">
            <div class="w-full sm:max-w-xs">
                <flux:field>
                    <flux:label for="booking-date">{{ __('Pilih tanggal bermain') }}</flux:label>
                    <select
                        id="booking-date"
                        wire:model.live="date"
                        data-flux-control
                        class="w-full rounded-lg border border-line px-3 py-2 text-sm text-ink"
                    >
                        @foreach ($dateOptions as $option)
                            <option value="{{ $option['value'] }}">
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                </flux:field>
            </div>

            <!-- Keterangan Warna Slot -->
            <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-ink">
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-3.5 rounded border slot-cell-available"></span>
                    <span>{{ __('Kosong') }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-3.5 rounded border slot-cell-selected"></span>
                    <span>{{ __('Dipilih') }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-3.5 rounded border slot-cell-occupied"></span>
                    <span>{{ __('Terisi') }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block size-3.5 rounded border slot-cell-past"></span>
                    <span>{{ __('Jam lewat') }}</span>
                </span>
            </div>
        </div>

        <!-- Grid Jadwal per Lapangan Aktif -->
        @if ($courts->isEmpty())
            <div class="rounded-lg border-2 border-dashed border-[#16A34A] dark:border-positive p-6 text-center">
                <p class="text-sm font-medium text-ink">
                    {{ __('Belum ada lapangan aktif yang dapat dipesan di venue ini.') }}
                </p>
            </div>
        @else
            <x-schedule-scroll wire:key="schedule-{{ $date }}" :first-free-hour="$firstFreeHour">
                <table class="w-full border-collapse text-left text-sm text-ink">
                    <thead class="bg-navbar text-white">
                        <tr>
                            <th class="schedule-sticky min-w-[124px] px-3 py-3 text-xs font-semibold text-white sm:min-w-[180px] sm:px-4">
                                {{ __('Lapangan') }}
                            </th>
                            @foreach ($hours as $hour)
                                <th data-hour-column="{{ $hour }}" class="min-w-[74px] px-2 py-3 text-center text-xs font-semibold text-white">
                                    {{ sprintf('%02d.00', $hour) }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-card">
                        @foreach ($courts as $court)
                            <tr>
                                <td class="schedule-sticky px-3 py-3 align-middle sm:px-4">
                                    <div class="font-semibold text-ink">{{ $court->name }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                        <span>{{ $sportLabels[$court->sport_type] ?? $court->sport_type }}</span>
                                        <span>&middot;</span>
                                        <span class="font-medium text-ink">
                                            Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}/{{ __('jam') }}
                                        </span>
                                    </div>
                                </td>

                                @foreach ($hours as $hour)
                                    @php
                                        $isOccupied = ! empty($occupied[$court->id][$hour]);
                                        $isPast = ! $isOccupied && $this->isPastHour($hour);
                                        $isSelected = ! $isOccupied
                                            && ! $isPast
                                            && $hasSelection
                                            && $selectedCourt?->id === $court->id
                                            && $selectedStartHour !== null
                                            && $hour >= $selectedStartHour
                                            && $hour < ($selectedStartHour + $duration);

                                        if ($isOccupied) {
                                            $slotStatus = 'terisi';
                                            $slotLabel = __('Terisi');
                                            $slotClass = 'slot-cell-occupied cursor-not-allowed';
                                        } elseif ($isPast) {
                                            $slotStatus = 'lewat';
                                            $slotLabel = __('Lewat');
                                            $slotClass = 'slot-cell-past cursor-not-allowed';
                                        } elseif ($isSelected) {
                                            $slotStatus = 'dipilih';
                                            $slotLabel = __('Dipilih');
                                            $slotClass = 'slot-cell-selected font-semibold cursor-pointer';
                                        } else {
                                            $slotStatus = 'kosong';
                                            $slotLabel = __('Kosong');
                                            $slotClass = 'slot-cell-available cursor-pointer';
                                        }
                                    @endphp

                                    <td class="p-1.5 text-center align-middle">
                                        <button
                                            type="button"
                                            wire:key="slot-{{ $court->id }}-{{ $date }}-{{ $hour }}"
                                            @if (! $isOccupied && ! $isPast)
                                                wire:click="selectSlot({{ $court->id }}, {{ $hour }})"
                                            @endif
                                            @disabled($isOccupied || $isPast)
                                            data-slot="{{ $court->id }}-{{ $hour }}"
                                            data-court-id="{{ $court->id }}"
                                            data-hour="{{ $hour }}"
                                            data-slot-status="{{ $slotStatus }}"
                                            class="flex w-full min-w-[64px] flex-col items-center justify-center rounded-md border px-2 py-2 text-xs transition-colors {{ $slotClass }}"
                                        >
                                            <span class="font-semibold">{{ sprintf('%02d.00', $hour) }}</span>
                                            <span class="text-[11px] leading-tight">{{ $slotLabel }}</span>
                                        </button>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-schedule-scroll>

            <p class="text-xs text-muted">
                {{ __('Klik sel jam mulai yang berwarna hijau pada tabel di atas, lalu sesuaikan durasi 1 sampai 4 jam di panel ringkasan.') }}
            </p>
        @endif
    </div>

    <!-- Kanan: Panel Ringkasan Pemesanan -->
    <div class="lg:col-span-4 rounded-xl border border-line border-t-4 !border-t-[#1D4ED8] dark:!border-t-highlight bg-card p-5 sm:p-6 shadow-none">
        <h2 class="text-lg font-bold text-ink">{{ __('Ringkasan pemesanan') }}</h2>
        <p class="mt-1 text-xs text-muted">{{ __('Rincian jadwal, total biaya sewa, dan uang muka (DP).') }}</p>

        <dl class="mt-4 space-y-3 border-t border-line pt-4 text-sm">
            <div class="flex items-start justify-between gap-2">
                <dt class="text-muted">{{ __('Venue') }}</dt>
                <dd class="text-right font-semibold text-ink">{{ $venue->name }}</dd>
            </div>

            <div class="flex items-start justify-between gap-2">
                <dt class="text-muted">{{ __('Tanggal') }}</dt>
                <dd class="text-right font-medium text-ink">{{ $formattedSelectedDate }}</dd>
            </div>

            <div class="flex items-start justify-between gap-2">
                <dt class="text-muted">{{ __('Lapangan') }}</dt>
                <dd class="text-right font-semibold text-ink">
                    @if ($hasSelection && $selectedCourt)
                        {{ $selectedCourt->name }}
                        <span class="block text-xs font-normal text-muted">
                            {{ $sportLabels[$selectedCourt->sport_type] ?? $selectedCourt->sport_type }}
                        </span>
                    @else
                        <span class="font-normal text-muted">{{ __('Belum dipilih') }}</span>
                    @endif
                </dd>
            </div>

            <div class="flex items-start justify-between gap-2">
                <dt class="text-muted">{{ __('Jam bermain') }}</dt>
                <dd class="text-right font-semibold text-ink">
                    @if ($hasSelection && $selectedStartHour !== null && $endHour !== null)
                        {{ sprintf('%02d.00–%02d.00', $selectedStartHour, $endHour) }}
                    @else
                        <span class="font-normal text-muted">{{ __('Belum dipilih') }}</span>
                    @endif
                </dd>
            </div>

            <div class="flex items-start justify-between gap-2">
                <dt class="text-muted">{{ __('Harga per jam') }}</dt>
                <dd class="text-right font-medium text-ink">
                    @if ($hasSelection)
                        Rp {{ number_format($pricePerHour, 0, ',', '.') }}
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </dd>
            </div>
        </dl>

        <!-- Pilihan Durasi 1–4 Jam -->
        <div class="mt-5 border-t border-line pt-4">
            <label class="block text-xs font-semibold text-ink mb-2">
                {{ __('Durasi bermain (1–4 jam)') }}
            </label>
            <div class="grid grid-cols-4 gap-2">
                @for ($d = 1; $d <= $maxConfigDuration; $d++)
                    @php
                        $isDurationDisabled = ! $hasSelection || $d > $maxAvailableDuration;
                        $isDurationActive = $hasSelection && $duration === $d;
                    @endphp
                    <button
                        type="button"
                        wire:click="setDuration({{ $d }})"
                        @disabled($isDurationDisabled)
                        data-duration="{{ $d }}"
                        class="rounded-lg border px-2.5 py-2 text-xs font-semibold transition-colors {{ $isDurationActive ? 'slot-cell-selected cursor-pointer' : ($isDurationDisabled ? 'border-line bg-input text-muted opacity-50 cursor-not-allowed' : 'border-line bg-input text-ink hover:border-brand cursor-pointer') }}"
                    >
                        {{ $d }} {{ __('jam') }}
                    </button>
                @endfor
            </div>
        </div>

        <!-- Perhitungan Total Harga dan DP 50% -->
        <div class="mt-5 space-y-2 rounded-lg border border-line bg-page p-4">
            <div class="flex items-center justify-between text-sm">
                <span class="font-medium text-muted">{{ __('Total harga') }}</span>
                <span class="text-base font-bold text-ink" data-test="summary-total">
                    Rp {{ number_format($totalPrice, 0, ',', '.') }}
                </span>
            </div>

            <div class="flex items-center justify-between text-sm">
                <span class="font-medium text-muted">{{ __('DP (:percent%)', ['percent' => $dpPercent]) }}</span>
                <span class="text-lg font-bold text-[#16A34A] dark:text-positive" data-test="summary-dp">
                    Rp {{ number_format($dpAmount, 0, ',', '.') }}
                </span>
            </div>
        </div>

        @php
            $panelError = $bookingError ?? ($errors->any() ? $errors->first() : null);
        @endphp

        @if ($panelError)
            <div
                class="mt-4 rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-900 dark:border-danger-line dark:bg-danger-light dark:text-danger-text"
                data-test="booking-error"
            >
                {{ $panelError }}
            </div>
        @endif

        @if ($isNonCustomerUser)
            <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-950 dark:border-amber-700 dark:bg-amber-950/80 dark:text-amber-200">
                {{ __('Masuk sebagai pelanggan untuk memesan') }}
            </div>
        @elseif ($bookingNotice)
            <div class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-950 dark:border-positive-line dark:bg-positive-light dark:text-positive-text">
                {{ $bookingNotice }}
            </div>
        @endif

        <!-- Tombol Booking Sekarang -->
        <div class="mt-5">
            <flux:button
                type="button"
                variant="primary"
                class="w-full"
                wire:click="bookNow"
                :disabled="! $hasSelection || $isNonCustomerUser"
                data-test="book-now-button"
            >
                {{ __('Booking Sekarang') }}
            </flux:button>
        </div>
    </div>
</div>


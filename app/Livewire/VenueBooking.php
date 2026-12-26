<?php

namespace App\Livewire;

use App\Http\Requests\StoreBookingRequest;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class VenueBooking extends Component
{
    public Venue $venue;

    public string $date = '';

    public ?int $selectedCourtId = null;

    public ?int $selectedStartHour = null;

    public int $duration = 1;

    public ?string $bookingNotice = null;

    public ?string $bookingError = null;

    public function mount(Venue $venue, ?string $initialDate = null): void
    {
        $this->venue = $venue;
        $rawDate = $initialDate ?? (string) request()->query('date', '');
        $this->date = $this->parseDateOrToday($rawDate);
    }

    public function updatedDate(string $value): void
    {
        $this->date = $this->parseDateOrToday($value);
        $this->selectedCourtId = null;
        $this->selectedStartHour = null;
        $this->duration = 1;
        $this->bookingNotice = null;
        $this->bookingError = null;
        $this->resetErrorBag();
    }

    public function selectDate(string $value): void
    {
        $this->updatedDate($value);
    }

    public function selectSlot(int $courtId, int $hour): void
    {
        $this->resetErrorBag();
        $this->bookingError = null;
        $this->bookingNotice = null;

        $court = $this->venue->courts()
            ->where('is_active', true)
            ->whereKey($courtId)
            ->first();

        if (! $court instanceof Court) {
            return;
        }

        if ($hour < $this->venue->open_hour || $hour >= $this->venue->close_hour) {
            return;
        }

        $occupied = $this->occupiedSlotsMap([$court->id]);

        if ($this->isPastHour($hour) || ! empty($occupied[$court->id][$hour])) {
            return;
        }

        $this->selectedCourtId = $court->id;
        $this->selectedStartHour = $hour;

        $maxDuration = $this->maxDurationFor($court->id, $hour, $occupied);
        $this->duration = max(1, min($this->duration, max(1, $maxDuration)));
    }

    public function setDuration(int $hours): void
    {
        $this->resetErrorBag();
        $this->bookingError = null;
        $this->bookingNotice = null;
        $this->duration = $hours;
    }

    public function updatedDuration(mixed $value): void
    {
        $this->setDuration((int) $value);
    }

    public function bookNow(BookingService $bookingService): void
    {
        $this->resetErrorBag();
        $this->bookingError = null;
        $this->bookingNotice = null;

        $user = auth()->user();

        if ($user === null) {
            $this->redirect(route('login'));

            return;
        }

        if (! $user->isRole('customer')) {
            $this->bookingNotice = 'Masuk sebagai pelanggan untuk memesan';

            return;
        }

        $formRequest = new StoreBookingRequest;

        try {
            /** @var array{court_id: int|string, date: string, start_hour: int|string, duration: int|string} $validated */
            $validated = Validator::make([
                'court_id' => $this->selectedCourtId,
                'date' => $this->date,
                'start_hour' => $this->selectedStartHour,
                'duration' => $this->duration,
            ], $formRequest->rules(), $formRequest->messages())->validate();

            $court = Court::with('venue')->findOrFail((int) $validated['court_id']);
            $start = (int) $validated['start_hour'];
            $duration = (int) $validated['duration'];

            $booking = $bookingService->create(
                $user,
                $court,
                (string) $validated['date'],
                $start,
                $start + $duration,
            );
        } catch (ValidationException $e) {
            /** @var string|null $firstMessage */
            $firstMessage = collect($e->errors())->flatten()->first();
            $this->bookingError = $firstMessage;

            throw $e;
        }

        session()->flash('status', 'Pemesanan berhasil dibuat. Silakan bayar DP sebelum batas waktu berakhir.');

        $this->redirect(route('customer.bookings.show', $booking));
    }

    public function isPastHour(int $hour): bool
    {
        $today = now()->startOfDay();
        $selectedDay = Carbon::parse($this->date)->startOfDay();

        return $selectedDay->lt($today) || ($selectedDay->isSameDay($today) && $hour <= now()->hour);
    }

    /**
     * @param  array<int, int>  $courtIds
     * @return array<int, array<int, bool>>
     */
    private function occupiedSlotsMap(array $courtIds): array
    {
        if ($courtIds === []) {
            return [];
        }

        $slots = BookingSlot::query()
            ->whereIn('court_id', $courtIds)
            ->whereDate('slot_date', $this->date)
            ->where('is_active', true)
            ->get(['court_id', 'slot_hour']);

        $map = [];
        foreach ($slots as $slot) {
            $map[(int) $slot->court_id][(int) $slot->slot_hour] = true;
        }

        return $map;
    }

    /**
     * @param  array<int, array<int, bool>>  $occupied
     */
    private function maxDurationFor(int $courtId, int $startHour, array $occupied): int
    {
        $maxConfig = (int) config('kapanmain.max_duration_hours', 4);
        $max = 0;

        for ($d = 1; $d <= $maxConfig; $d++) {
            $hour = $startHour + $d - 1;
            if (
                $hour >= $this->venue->close_hour
                || ! empty($occupied[$courtId][$hour])
                || $this->isPastHour($hour)
            ) {
                break;
            }
            $max = $d;
        }

        return $max;
    }

    private function parseDateOrToday(string $rawDate): string
    {
        if ($rawDate !== '') {
            try {
                return Carbon::parse($rawDate)->startOfDay()->toDateString();
            } catch (\Throwable) {
                //
            }
        }

        return now()->startOfDay()->toDateString();
    }

    public function render(): View
    {
        $courts = $this->venue->courts()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $hours = $this->venue->open_hour < $this->venue->close_hour
            ? range($this->venue->open_hour, $this->venue->close_hour - 1)
            : [];

        $occupied = $this->occupiedSlotsMap($courts->pluck('id')->map(fn ($id) => (int) $id)->all());

        $firstFreeHour = collect($hours)->first(
            fn (int $hour): bool => ! $this->isPastHour($hour)
                && $courts->contains(fn (Court $court): bool => empty($occupied[$court->id][$hour])),
        );

        /** @var Court|null $selectedCourt */
        $selectedCourt = $this->selectedCourtId !== null
            ? $courts->firstWhere('id', $this->selectedCourtId)
            : null;

        $maxAvailableDuration = ($selectedCourt !== null && $this->selectedStartHour !== null)
            ? $this->maxDurationFor($selectedCourt->id, $this->selectedStartHour, $occupied)
            : (int) config('kapanmain.max_duration_hours', 4);

        $hasSelection = $selectedCourt !== null && $this->selectedStartHour !== null && $maxAvailableDuration >= 1;
        $displayDuration = $hasSelection ? max(1, min($this->duration, $maxAvailableDuration)) : max(1, min($this->duration, (int) config('kapanmain.max_duration_hours', 4)));
        $endHour = ($hasSelection && $this->selectedStartHour !== null) ? $this->selectedStartHour + $displayDuration : null;

        $pricePerHour = $selectedCourt !== null ? (int) $selectedCourt->price_per_hour : 0;
        $totalPrice = $hasSelection ? $pricePerHour * $displayDuration : 0;
        $dpPercent = (int) config('kapanmain.dp_percent', 50);
        $dpAmount = $totalPrice > 0 ? (int) ceil($totalPrice * $dpPercent / 100) : 0;

        $today = now()->startOfDay();
        $maxDaysAhead = (int) config('kapanmain.max_days_ahead', 30);
        $dateOptions = [];
        for ($i = 0; $i <= $maxDaysAhead; $i++) {
            $day = $today->copy()->addDays($i);
            $dateOptions[] = [
                'value' => $day->toDateString(),
                'label' => $day->locale('id')->translatedFormat('l, d M Y'),
            ];
        }

        $formattedSelectedDate = Carbon::parse($this->date)->locale('id')->translatedFormat('l, d M Y');

        return view('livewire.venue-booking', [
            'courts' => $courts,
            'hours' => $hours,
            'occupied' => $occupied,
            'firstFreeHour' => $firstFreeHour,
            'selectedCourt' => $selectedCourt,
            'hasSelection' => $hasSelection,
            'duration' => $displayDuration,
            'endHour' => $endHour,
            'maxAvailableDuration' => $maxAvailableDuration,
            'maxConfigDuration' => (int) config('kapanmain.max_duration_hours', 4),
            'pricePerHour' => $pricePerHour,
            'totalPrice' => $totalPrice,
            'dpPercent' => $dpPercent,
            'dpAmount' => $dpAmount,
            'dateOptions' => $dateOptions,
            'minDate' => $today->toDateString(),
            'maxDate' => $today->copy()->addDays($maxDaysAhead)->toDateString(),
            'formattedSelectedDate' => $formattedSelectedDate,
        ]);
    }
}

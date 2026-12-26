<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Venue;
use App\Services\BookingExpiryService;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const VALID_STATUSES = [
        'menunggu_pembayaran',
        'menunggu_verifikasi',
        'terkonfirmasi',
        'selesai',
        'dibatalkan',
        'kedaluwarsa',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        $rawDate = trim((string) $request->query('date', ''));
        $filterDate = $this->parseValidDate($rawDate);

        $rawStatus = (string) $request->query('status', '');
        $filterStatus = in_array($rawStatus, self::VALID_STATUSES, true) ? $rawStatus : '';

        $venues = $request->user()
            ->venues()
            ->with([
                'courts' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();

        $venueIds = $venues->pluck('id');
        $allCourtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        $bookings = Booking::query()
            ->with([
                'customer',
                'court' => fn ($query) => $query->withTrashed()->with('venue'),
            ])
            ->whereIn('court_id', $allCourtIds)
            ->when($filterDate !== '', fn ($query) => $query->whereDate('booking_date', $filterDate))
            ->when($filterStatus !== '', fn ($query) => $query->where('status', $filterStatus))
            ->latest()
            ->get();

        $gridDate = $filterDate !== '' ? $filterDate : now()->toDateString();
        $activeCourtIds = $venues->flatMap(fn ($venue) => $venue->courts->pluck('id'))->values();

        $occupiedMap = [];
        if ($activeCourtIds->isNotEmpty()) {
            $activeSlots = BookingSlot::query()
                ->with('booking')
                ->whereIn('court_id', $activeCourtIds)
                ->whereDate('slot_date', $gridDate)
                ->where('is_active', true)
                ->get();

            foreach ($activeSlots as $slot) {
                $occupiedMap[(int) $slot->court_id][(int) $slot->slot_hour] = $slot->booking?->code ?? 'Terisi';
            }
        }

        $firstBookableHour = match (true) {
            $gridDate < now()->toDateString() => 24,
            $gridDate === now()->toDateString() => now()->hour + 1,
            default => 0,
        };
        $firstFreeHours = $venues->mapWithKeys(fn (Venue $venue): array => [
            $venue->id => collect(range(0, 23))->first(
                fn (int $hour): bool => $hour >= max($venue->open_hour, $firstBookableHour)
                    && $hour < $venue->close_hour
                    && $venue->courts->contains(fn (Court $court): bool => ! isset($occupiedMap[$court->id][$hour])),
            ),
        ]);

        return view('owner.bookings.index', [
            'venues' => $venues,
            'firstFreeHours' => $firstFreeHours,
            'bookings' => $bookings,
            'filterDate' => $filterDate,
            'filterStatus' => $filterStatus,
            'gridDate' => $gridDate,
            'formattedGridDate' => Carbon::parse($gridDate)->locale('id')->translatedFormat('l, d M Y'),
            'occupiedMap' => $occupiedMap,
        ]);
    }

    public function show(Request $request, Booking $booking, BookingExpiryService $expiry): View
    {
        Gate::authorize('view', $booking);

        if ($expiry->isOverdue($booking)) {
            $expiry->syncAndRelease($booking);
        }

        $venueIds = $request->user()->venues()->pluck('id');
        $courtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        $ownedBooking = Booking::query()
            ->with([
                'customer',
                'court' => fn ($query) => $query->withTrashed()->with('venue'),
                'payments' => fn ($query) => $query->with('verifier')->latest(),
            ])
            ->whereIn('court_id', $courtIds)
            ->findOrFail($booking->id);

        return view('owner.bookings.show', [
            'booking' => $ownedBooking,
        ]);
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('complete', $booking);

        $venueIds = $request->user()->venues()->pluck('id');
        $courtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        $ownedBooking = Booking::query()
            ->whereIn('court_id', $courtIds)
            ->findOrFail($booking->id);

        if ($ownedBooking->status !== 'terkonfirmasi') {
            $message = 'Booking hanya dapat ditandai selesai saat berstatus terkonfirmasi.';

            return redirect()
                ->route('owner.bookings.show', $ownedBooking)
                ->with('error', $message)
                ->withErrors(['booking' => $message]);
        }

        $scheduleEndAt = Carbon::parse($ownedBooking->booking_date->toDateString())
            ->startOfDay()
            ->addHours((int) $ownedBooking->end_hour);

        if (now()->lt($scheduleEndAt)) {
            $message = 'Booking baru dapat ditandai selesai setelah tanggal dan jam selesai bermain lewat.';

            return redirect()
                ->route('owner.bookings.show', $ownedBooking)
                ->with('error', $message)
                ->withErrors(['booking' => $message]);
        }

        $ownedBooking->forceFill([
            'status' => 'selesai',
        ])->save();

        return redirect()
            ->route('owner.bookings.show', $ownedBooking)
            ->with('status', 'Booking berhasil ditandai selesai.');
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $venueIds = $request->user()->venues()->pluck('id');
        $courtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        $ownedBooking = Booking::query()
            ->whereIn('court_id', $courtIds)
            ->findOrFail($booking->id);

        if (! in_array($ownedBooking->status, ['menunggu_pembayaran', 'menunggu_verifikasi', 'terkonfirmasi'], true)) {
            $message = 'Booking dengan status ini tidak dapat dibatalkan.';

            return redirect()
                ->route('owner.bookings.show', $ownedBooking)
                ->with('error', $message)
                ->withErrors(['booking' => $message]);
        }

        $bookingService->release($ownedBooking, 'dibatalkan');

        return redirect()
            ->route('owner.bookings.show', $ownedBooking)
            ->with('status', 'Booking berhasil dibatalkan dan jadwal lapangan telah dilepas.');
    }

    private function parseValidDate(string $rawDate): string
    {
        if ($rawDate === '') {
            return '';
        }

        try {
            return Carbon::parse($rawDate)->startOfDay()->toDateString();
        } catch (\Throwable) {
            return '';
        }
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        $bookings = $request->user()
            ->bookings()
            ->with(['court' => fn ($query) => $query->withTrashed()->with('venue')])
            ->latest()
            ->get();

        return view('customer.bookings.index', [
            'bookings' => $bookings,
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $bookingService): RedirectResponse
    {
        $validated = $request->validated();

        $court = Court::with('venue')->findOrFail((int) $validated['court_id']);
        $start = (int) $validated['start_hour'];
        $duration = (int) $validated['duration'];

        $booking = $bookingService->create(
            $request->user(),
            $court,
            (string) $validated['date'],
            $start,
            $start + $duration,
        );

        return redirect()
            ->route('customer.bookings.show', $booking)
            ->with('status', 'Pemesanan berhasil dibuat. Silakan unggah bukti pembayaran DP sebelum batas waktu berakhir.');
    }

    public function show(Request $request, Booking $booking, BookingService $bookingService): View
    {
        Gate::authorize('view', $booking);

        $ownedBooking = $request->user()
            ->bookings()
            ->with([
                'court' => fn ($query) => $query->withTrashed()->with('venue'),
                'payments' => fn ($query) => $query->latest(),
            ])
            ->findOrFail($booking->id);

        if (
            $ownedBooking->status === 'menunggu_pembayaran'
            && $ownedBooking->expires_at !== null
            && $ownedBooking->expires_at->isPast()
        ) {
            $bookingService->release($ownedBooking, 'kedaluwarsa');
        }

        return view('customer.bookings.show', [
            'booking' => $ownedBooking,
        ]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $ownedBooking = $request->user()
            ->bookings()
            ->findOrFail($booking->id);

        if (! in_array($ownedBooking->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
            $message = 'Pemesanan dengan status ini tidak dapat dibatalkan.';

            return redirect()
                ->route('customer.bookings.show', $ownedBooking)
                ->with('error', $message)
                ->withErrors(['booking' => $message]);
        }

        $bookingService->release($ownedBooking, 'dibatalkan');

        return redirect()
            ->route('customer.bookings.show', $ownedBooking)
            ->with('status', 'Pemesanan berhasil dibatalkan dan slot jadwal telah dilepas.');
    }
}


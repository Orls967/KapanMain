<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $venueIds = $request->user()->venues()->pluck('id');
        $courtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        $todayBookingsCount = Booking::query()
            ->whereIn('court_id', $courtIds)
            ->whereDate('booking_date', now()->toDateString())
            ->count();

        $pendingVerificationCount = Booking::query()
            ->whereIn('court_id', $courtIds)
            ->where('status', 'menunggu_verifikasi')
            ->count();

        $monthlyBookings = Booking::query()
            ->whereIn('court_id', $courtIds)
            ->whereYear('booking_date', now()->year)
            ->whereMonth('booking_date', now()->month);

        $monthlyBookingValue = (int) (clone $monthlyBookings)
            ->whereIn('status', Booking::CONFIRMED_STATUSES)
            ->sum('total_price');

        $monthlyDpReceived = (int) Payment::query()
            ->where('status', 'verified')
            ->whereIn('booking_id', $monthlyBookings->select('id'))
            ->sum('amount');

        $activeCourtsCount = Court::query()
            ->whereIn('venue_id', $venueIds)
            ->where('is_active', true)
            ->count();

        $recentBookings = Booking::query()
            ->with([
                'customer',
                'court' => fn ($query) => $query->withTrashed()->with('venue'),
            ])
            ->whereIn('court_id', $courtIds)
            ->latest()
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('owner.dashboard', [
            'todayBookingsCount' => $todayBookingsCount,
            'pendingVerificationCount' => $pendingVerificationCount,
            'monthlyBookingValue' => $monthlyBookingValue,
            'monthlyDpReceived' => $monthlyDpReceived,
            'activeCourtsCount' => $activeCourtsCount,
            'recentBookings' => $recentBookings,
        ]);
    }
}

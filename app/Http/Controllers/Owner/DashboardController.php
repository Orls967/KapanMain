<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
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

        $monthlyRevenue = (int) Booking::query()
            ->whereIn('court_id', $courtIds)
            ->whereIn('status', ['terkonfirmasi', 'selesai'])
            ->whereYear('booking_date', now()->year)
            ->whereMonth('booking_date', now()->month)
            ->sum('total_price');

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
            'monthlyRevenue' => $monthlyRevenue,
            'activeCourtsCount' => $activeCourtsCount,
            'recentBookings' => $recentBookings,
        ]);
    }
}


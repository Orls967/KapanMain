<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $pendingVenuesCount = Venue::where('status', 'pending')->count();
        $activeVenuesCount = Venue::where('status', 'active')->count();
        $ownersCount = User::where('role', 'owner')->count();
        $customersCount = User::where('role', 'customer')->count();
        $monthlyBookingsCount = Booking::query()
            ->whereYear('booking_date', now()->year)
            ->whereMonth('booking_date', now()->month)
            ->count();
        $usersCount = User::count();

        $pendingVenues = Venue::with('owner')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('admin.dashboard', [
            'pendingVenuesCount' => $pendingVenuesCount,
            'activeVenuesCount' => $activeVenuesCount,
            'ownersCount' => $ownersCount,
            'customersCount' => $customersCount,
            'monthlyBookingsCount' => $monthlyBookingsCount,
            'usersCount' => $usersCount,
            'bookingsCount' => $monthlyBookingsCount,
            'pendingVenues' => $pendingVenues,
        ]);
    }
}


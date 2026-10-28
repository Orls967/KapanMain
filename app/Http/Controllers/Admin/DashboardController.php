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
        $activeVenuesCount = Venue::where('status', 'active')->count();
        $pendingVenuesCount = Venue::where('status', 'pending')->count();
        $usersCount = User::count();
        $bookingsCount = Booking::count();

        $pendingVenues = Venue::with('owner')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('admin.dashboard', [
            'activeVenuesCount' => $activeVenuesCount,
            'pendingVenuesCount' => $pendingVenuesCount,
            'usersCount' => $usersCount,
            'bookingsCount' => $bookingsCount,
            'pendingVenues' => $pendingVenues,
        ]);
    }
}


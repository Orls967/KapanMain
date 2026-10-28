<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $validStatuses = ['pending', 'active', 'inactive'];
        $activeFilter = in_array($status, $validStatuses, true) ? $status : null;

        $venues = Venue::with('owner')
            ->withCount('courts')
            ->when($activeFilter !== null, fn ($query) => $query->where('status', $activeFilter))
            ->latest()
            ->get();

        return view('admin.venues.index', [
            'venues' => $venues,
            'activeFilter' => $activeFilter,
            'counts' => [
                'all' => Venue::count(),
                'pending' => Venue::where('status', 'pending')->count(),
                'active' => Venue::where('status', 'active')->count(),
                'inactive' => Venue::where('status', 'inactive')->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, Venue $venue): RedirectResponse
    {
        if ($request->filled('status')) {
            $validated = $request->validate([
                'status' => ['required', 'string', 'in:pending,active,inactive'],
            ], [
                'status.required' => 'Status venue wajib dipilih.',
                'status.in' => 'Status venue tidak valid.',
            ]);

            $newStatus = $validated['status'];
        } else {
            $newStatus = $venue->status === 'active' ? 'inactive' : 'active';
        }

        $venue->forceFill([
            'status' => $newStatus,
        ])->save();

        $statusMessage = $newStatus === 'active'
            ? "Venue {$venue->name} berhasil diaktifkan."
            : "Venue {$venue->name} telah dinonaktifkan.";

        return back()->with('status', $statusMessage);
    }
}


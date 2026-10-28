<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourtRequest;
use App\Http\Requests\UpdateCourtRequest;
use App\Models\Court;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourtController extends Controller
{
    public function index(Request $request, Venue $venue): View
    {
        Gate::authorize('viewAny', [Court::class, $venue]);

        $ownedVenue = $request->user()->venues()->findOrFail($venue->id);
        $courts = $ownedVenue->courts()->orderBy('name')->get();

        return view('owner.courts.index', [
            'venue' => $ownedVenue,
            'courts' => $courts,
            'editingCourt' => null,
        ]);
    }

    public function create(Request $request, Venue $venue): View
    {
        Gate::authorize('create', [Court::class, $venue]);

        $ownedVenue = $request->user()->venues()->findOrFail($venue->id);
        $courts = $ownedVenue->courts()->orderBy('name')->get();

        return view('owner.courts.index', [
            'venue' => $ownedVenue,
            'courts' => $courts,
            'editingCourt' => null,
        ]);
    }

    public function store(StoreCourtRequest $request, Venue $venue): RedirectResponse
    {
        Gate::authorize('create', [Court::class, $venue]);

        $ownedVenue = $request->user()->venues()->findOrFail($venue->id);
        $validated = $request->validated();

        $ownedVenue->courts()->create([
            'name' => $validated['name'],
            'sport_type' => $validated['sport_type'],
            'price_per_hour' => (int) $validated['price_per_hour'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()
            ->route('owner.venues.courts.index', $ownedVenue)
            ->with('status', 'Lapangan berhasil ditambahkan.');
    }

    public function edit(Request $request, Court $court): View
    {
        Gate::authorize('update', $court);

        $ownedVenue = $request->user()->venues()->findOrFail($court->venue_id);
        $editingCourt = $ownedVenue->courts()->findOrFail($court->id);
        $courts = $ownedVenue->courts()->orderBy('name')->get();

        return view('owner.courts.index', [
            'venue' => $ownedVenue,
            'courts' => $courts,
            'editingCourt' => $editingCourt,
        ]);
    }

    public function update(UpdateCourtRequest $request, Court $court): RedirectResponse
    {
        Gate::authorize('update', $court);

        $ownedVenue = $request->user()->venues()->findOrFail($court->venue_id);
        $ownedCourt = $ownedVenue->courts()->findOrFail($court->id);
        $validated = $request->validated();

        $ownedCourt->update([
            'name' => $validated['name'],
            'sport_type' => $validated['sport_type'],
            'price_per_hour' => (int) $validated['price_per_hour'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $ownedCourt->is_active,
        ]);

        return redirect()
            ->route('owner.venues.courts.index', $ownedVenue)
            ->with('status', 'Data lapangan berhasil diperbarui.');
    }

    public function destroy(Request $request, Court $court): RedirectResponse
    {
        Gate::authorize('delete', $court);

        $ownedVenue = $request->user()->venues()->findOrFail($court->venue_id);
        $ownedCourt = $ownedVenue->courts()->findOrFail($court->id);

        $hasActiveBookings = $ownedCourt->bookings()
            ->whereIn('status', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'terkonfirmasi',
            ])
            ->exists();

        if ($hasActiveBookings) {
            $message = 'Lapangan tidak dapat dihapus karena masih memiliki booking berstatus menunggu pembayaran, menunggu verifikasi, atau terkonfirmasi.';

            return redirect()
                ->route('owner.venues.courts.index', $ownedVenue)
                ->with('error', $message)
                ->withErrors(['court' => $message]);
        }

        $ownedCourt->delete();

        return redirect()
            ->route('owner.venues.courts.index', $ownedVenue)
            ->with('status', 'Lapangan berhasil dihapus.');
    }
}


<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVenueRequest;
use App\Http\Requests\UpdateVenueRequest;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Venue::class);

        $venues = $request->user()
            ->venues()
            ->withCount('courts')
            ->latest()
            ->get();

        return view('owner.venues.index', [
            'venues' => $venues,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Venue::class);

        return view('owner.venues.create');
    }

    public function store(StoreVenueRequest $request): RedirectResponse
    {
        Gate::authorize('create', Venue::class);

        $validated = $request->validated();

        $baseSlug = Str::slug($validated['name']);
        do {
            $slug = ($baseSlug !== '' ? $baseSlug.'-' : '').Str::lower(Str::random(4));
        } while (Venue::where('slug', $slug)->exists());

        $venue = $request->user()->venues()->make([
            ...$validated,
            'slug' => $slug,
        ]);

        $venue->forceFill([
            'owner_id' => $request->user()->id,
            'status' => 'pending',
        ])->save();

        return redirect()
            ->route('owner.venues.courts.index', $venue)
            ->with('status', 'Venue berhasil ditambahkan dan sedang menunggu verifikasi admin.');
    }

    public function show(Request $request, Venue $venue): View
    {
        Gate::authorize('view', $venue);

        $ownedVenue = $request->user()->venues()->findOrFail($venue->id);
        $courts = $ownedVenue->courts()->orderBy('name')->get();

        return view('owner.courts.index', [
            'venue' => $ownedVenue,
            'courts' => $courts,
            'editingCourt' => null,
        ]);
    }

    public function edit(Request $request, Venue $venue): View
    {
        Gate::authorize('update', $venue);

        $ownedVenue = $request->user()->venues()->findOrFail($venue->id);

        return view('owner.venues.edit', [
            'venue' => $ownedVenue,
        ]);
    }

    public function update(UpdateVenueRequest $request, Venue $venue): RedirectResponse
    {
        Gate::authorize('update', $venue);

        $ownedVenue = $request->user()->venues()->findOrFail($venue->id);
        $ownedVenue->update($request->validated());

        return redirect()
            ->route('owner.venues.courts.index', $ownedVenue)
            ->with('status', 'Profil venue berhasil diperbarui.');
    }
}


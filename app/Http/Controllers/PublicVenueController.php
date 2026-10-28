<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PublicVenueController extends Controller
{
    public function index(Request $request): View
    {
        $city = trim((string) $request->query('city', ''));
        $sportInput = (string) $request->query('sport_type', $request->query('sport', ''));
        $sportType = in_array($sportInput, ['futsal', 'badminton', 'mini_soccer'], true)
            ? $sportInput
            : '';

        $cities = Venue::query()
            ->where('status', 'active')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $venues = Venue::query()
            ->where('status', 'active')
            ->with([
                'courts' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('price_per_hour'),
            ])
            ->when($city !== '', fn ($query) => $query->where('city', $city))
            ->when($sportType !== '', fn ($query) => $query->whereHas(
                'courts',
                fn ($courtQuery) => $courtQuery
                    ->where('is_active', true)
                    ->where('sport_type', $sportType),
            ))
            ->orderBy('name')
            ->get();

        return view('venues.index', [
            'venues' => $venues,
            'cities' => $cities,
            'selectedCity' => $city,
            'selectedSport' => $sportType,
        ]);
    }

    public function show(Request $request, Venue $venue): View
    {
        abort_unless($venue->status === 'active', 404);

        $date = $this->resolveDate((string) $request->query('date', ''));

        return view('venues.show', [
            'venue' => $venue,
            'initialDate' => $date,
        ]);
    }

    private function resolveDate(string $rawDate): string
    {
        $today = now()->startOfDay();
        $maxDay = $today->copy()->addDays((int) config('kapanmain.max_days_ahead', 30));

        if ($rawDate !== '') {
            try {
                $parsed = Carbon::parse($rawDate)->startOfDay();
                if (! $parsed->lt($today) && ! $parsed->gt($maxDay)) {
                    return $parsed->toDateString();
                }
            } catch (\Throwable) {
                //
            }
        }

        return $today->toDateString();
    }
}


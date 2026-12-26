<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const STATUS_KEYS = [
        'menunggu_pembayaran',
        'menunggu_verifikasi',
        'terkonfirmasi',
        'selesai',
        'dibatalkan',
        'kedaluwarsa',
    ];

    private const STATUS_LABELS = [
        'menunggu_pembayaran' => 'Menunggu pembayaran',
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'terkonfirmasi' => 'Terkonfirmasi',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        [$startDate, $endDate] = $this->resolveDateRange($request);

        $venueIds = $request->user()->venues()->pluck('id');
        $courts = Court::withTrashed()
            ->with('venue')
            ->whereIn('venue_id', $venueIds)
            ->orderBy('venue_id')
            ->orderBy('name')
            ->get();

        $courtIds = $courts->pluck('id');

        $bookings = Booking::query()
            ->with([
                'customer',
                'court' => fn ($query) => $query->withTrashed()->with('venue'),
            ])
            ->whereIn('court_id', $courtIds)
            ->whereDate('booking_date', '>=', $startDate)
            ->whereDate('booking_date', '<=', $endDate)
            ->withSum(['payments as dp_received' => fn ($query) => $query->where('status', 'verified')], 'amount')
            ->orderBy('booking_date')
            ->orderBy('start_hour')
            ->orderBy('id')
            ->get();

        $statusCounts = array_fill_keys(self::STATUS_KEYS, 0);
        foreach ($bookings as $booking) {
            if (array_key_exists($booking->status, $statusCounts)) {
                $statusCounts[$booking->status]++;
            }
        }

        $totalHoursUsed = (int) $bookings->whereIn('status', Booking::CONFIRMED_STATUSES)->sum(
            fn (Booking $booking) => max(0, (int) $booking->end_hour - (int) $booking->start_hour)
        );

        $bookingsByCourt = $bookings->groupBy('court_id');

        $visibleCourts = $courts->filter(function (Court $court) use ($bookingsByCourt): bool {
            return ! $court->trashed() || $bookingsByCourt->has($court->id);
        })->values();

        $courtBreakdown = $visibleCourts->map(function (Court $court) use ($bookingsByCourt): array {
            $courtBookings = $bookingsByCourt->get($court->id, collect());

            $hoursUsed = (int) $courtBookings->whereIn('status', Booking::CONFIRMED_STATUSES)->sum(
                fn (Booking $booking) => max(0, (int) $booking->end_hour - (int) $booking->start_hour)
            );

            return [
                'court' => $court,
                'venue_name' => $court->venue?->name ?? '-',
                'court_name' => $court->name,
                'sport_type' => $court->sport_type,
                'bookings_count' => $courtBookings->count(),
                'hours_used' => $hoursUsed,
                'booking_value' => $this->bookingValue($courtBookings),
                'dp_received' => $this->dpReceived($courtBookings),
            ];
        });

        return view('owner.reports.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'formattedStartDate' => Carbon::parse($startDate)->locale('id')->translatedFormat('l, d M Y'),
            'formattedEndDate' => Carbon::parse($endDate)->locale('id')->translatedFormat('l, d M Y'),
            'bookings' => $bookings,
            'totalBookingsCount' => $bookings->count(),
            'statusCounts' => $statusCounts,
            'totalBookingValue' => $this->bookingValue($bookings),
            'totalDpReceived' => $this->dpReceived($bookings),
            'totalHoursUsed' => $totalHoursUsed,
            'courtBreakdown' => $courtBreakdown,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Booking::class);

        [$startDate, $endDate] = $this->resolveDateRange($request);

        $venueIds = $request->user()->venues()->pluck('id');
        $courtIds = Court::withTrashed()->whereIn('venue_id', $venueIds)->pluck('id');

        $bookings = Booking::query()
            ->with([
                'customer',
                'court' => fn ($query) => $query->withTrashed()->with('venue'),
            ])
            ->whereIn('court_id', $courtIds)
            ->whereDate('booking_date', '>=', $startDate)
            ->whereDate('booking_date', '<=', $endDate)
            ->withSum(['payments as dp_received' => fn ($query) => $query->where('status', 'verified')], 'amount')
            ->orderBy('booking_date')
            ->orderBy('start_hour')
            ->orderBy('id')
            ->get();

        $filename = sprintf('laporan-kapanmain-%s_%s.csv', $startDate, $endDate);

        return response()->streamDownload(function () use ($bookings): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv(
                $handle,
                ['Kode', 'Tanggal', 'Jam', 'Venue', 'Lapangan', 'Pelanggan', 'Status', 'Total', 'DP', 'Nilai booking', 'DP diterima'],
                ',',
                '"',
                ''
            );

            foreach ($bookings as $booking) {
                fputcsv(
                    $handle,
                    [
                        $booking->code,
                        $booking->booking_date?->toDateString() ?? '',
                        sprintf('%02d.00-%02d.00', $booking->start_hour, $booking->end_hour),
                        $booking->court?->venue?->name ?? '-',
                        $booking->court?->name ?? '-',
                        $booking->customer?->name ?? '-',
                        self::STATUS_LABELS[$booking->status] ?? str($booking->status)->headline()->toString(),
                        $booking->total_price,
                        $booking->dp_amount,
                        $booking->reportedValue(),
                        (int) $booking->getAttribute('dp_received'),
                    ],
                    ',',
                    '"',
                    ''
                );
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     */
    private function bookingValue(Collection $bookings): int
    {
        return (int) $bookings->sum(fn (Booking $booking): int => $booking->reportedValue());
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     */
    private function dpReceived(Collection $bookings): int
    {
        return (int) $bookings->sum(fn (Booking $booking): int => (int) $booking->getAttribute('dp_received'));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDateRange(Request $request): array
    {
        $defaultStart = now()->startOfMonth()->toDateString();
        $defaultEnd = now()->endOfMonth()->toDateString();

        $rawStart = $request->query('start_date', $request->query('from', ''));
        $rawEnd = $request->query('end_date', $request->query('to', ''));

        $startInput = is_string($rawStart) && trim($rawStart) !== '' ? trim($rawStart) : $defaultStart;
        $endInput = is_string($rawEnd) && trim($rawEnd) !== '' ? trim($rawEnd) : $defaultEnd;

        $request->merge([
            'start_date' => $startInput,
            'end_date' => $endInput,
        ]);

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'start_date.required' => 'Tanggal awal wajib diisi.',
            'start_date.date' => 'Format tanggal awal tidak valid.',
            'end_date.required' => 'Tanggal akhir wajib diisi.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        return [
            Carbon::parse($validated['start_date'])->toDateString(),
            Carbon::parse($validated['end_date'])->toDateString(),
        ];
    }
}

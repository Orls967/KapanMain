<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function create(User $customer, Court $court, string $date, int $start, int $end): Booking
    {
        $court->loadMissing('venue');
        $venue = $court->venue;
        $day = Carbon::parse($date)->startOfDay();
        $today = now()->startOfDay();
        $duration = $end - $start;

        if (! $court->is_active || $venue->status !== 'active') {
            $this->fail('court_id', 'Lapangan ini sedang tidak dapat dipesan.');
        }
        if ($day->lt($today) || $day->gt($today->copy()->addDays(config('kapanmain.max_days_ahead')))) {
            $this->fail('date', 'Tanggal harus antara hari ini dan 30 hari ke depan.');
        }
        if ($duration < 1 || $duration > config('kapanmain.max_duration_hours')) {
            $this->fail('duration', 'Durasi pemesanan 1 sampai 4 jam.');
        }
        if ($start < $venue->open_hour || $end > $venue->close_hour) {
            $this->fail('start_hour', 'Jam di luar jam operasional venue.');
        }
        if ($day->isSameDay($today) && $start <= now()->hour) {
            $this->fail('start_hour', 'Jam yang dipilih sudah lewat.');
        }

        try {
            return DB::transaction(function () use ($customer, $court, $day, $start, $end, $duration) {
                $total = $duration * $court->price_per_hour;

                $booking = Booking::create([
                    'code' => 'KM-' . strtoupper(Str::random(8)),
                    'court_id' => $court->id,
                    'customer_id' => $customer->id,
                    'booking_date' => $day->toDateString(),
                    'start_hour' => $start,
                    'end_hour' => $end,
                    'total_price' => $total,
                    'dp_amount' => (int) ceil($total * config('kapanmain.dp_percent') / 100),
                    'status' => 'menunggu_pembayaran',
                    'expires_at' => now()->addMinutes(config('kapanmain.payment_window_minutes')),
                ]);

                for ($h = $start; $h < $end; $h++) {
                    $booking->slots()->create([
                        'court_id' => $court->id,
                        'slot_date' => $day->toDateString(),
                        'slot_hour' => $h,
                        'is_active' => true,
                    ]);
                }

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            $this->fail('start_hour', 'Maaf, sebagian jam yang dipilih baru saja dipesan orang lain.');
        }
    }

    /** Dipakai untuk status dibatalkan dan kedaluwarsa: slot dilepas, riwayat tetap ada. */
    public function release(Booking $booking, string $status): void
    {
        DB::transaction(function () use ($booking, $status) {
            $booking->update(['status' => $status]);
            $booking->slots()->update(['is_active' => null]);
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
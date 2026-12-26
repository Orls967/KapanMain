<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class BookingExpiryService
{
    /** Penundaan pelepasan paling lama bila Midtrans tidak merespons. */
    private const GRACE_MINUTES = 5;

    public function __construct(
        private readonly BookingService $bookings,
        private readonly MidtransService $midtrans,
    ) {}

    /** Menutup semua booking yang batas bayarnya lewat, atau yang belum diverifikasi sampai jam bermain selesai. */
    public function releaseOverdue(): void
    {
        Booking::query()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->where('status', 'menunggu_pembayaran')
                    ->where('expires_at', '<', now()))
                ->orWhere(fn (Builder $query) => $query
                    ->where('status', 'menunggu_verifikasi')
                    ->whereDate('booking_date', '<=', now()->toDateString())))
            ->eachById(function (Booking $booking): void {
                if ($this->isOverdue($booking)) {
                    $this->syncAndRelease($booking);
                }
            });
    }

    public function isOverdue(Booking $booking): bool
    {
        return (bool) $this->deadline($booking)?->isPast();
    }

    /**
     * Mencocokkan transaksi Midtrans yang tertunda, lalu melepas booking bila batas waktunya sudah lewat.
     *
     * @return bool false bila status Midtrans belum dapat dipastikan
     */
    public function syncAndRelease(Booking $booking): bool
    {
        $confirmed = true;

        foreach ($booking->payments()->pendingMidtrans()->get() as $payment) {
            try {
                $this->midtrans->sync($payment);
            } catch (MidtransException) {
                $confirmed = false;
            }
        }

        DB::transaction(function () use ($booking, $confirmed): void {
            $locked = Booking::query()->lockForUpdate()->find($booking->id);

            if ($locked === null || ! $this->isOverdue($locked)) {
                return;
            }

            if ($confirmed || $this->deadline($locked)?->addMinutes(self::GRACE_MINUTES)->isPast()) {
                $this->bookings->release($locked, 'kedaluwarsa');
            }
        });

        return $confirmed;
    }

    private function deadline(Booking $booking): ?CarbonImmutable
    {
        return match ($booking->status) {
            'menunggu_pembayaran' => $booking->expires_at?->toImmutable(),
            'menunggu_verifikasi' => $booking->booking_date->toImmutable()->startOfDay()->addHours($booking->end_hour),
            default => null,
        };
    }
}

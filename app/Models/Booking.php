<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    /** Status yang dihitung sebagai nilai booking dan jam terpakai. */
    public const CONFIRMED_STATUSES = ['terkonfirmasi', 'selesai'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'total_price' => 'integer',
            'dp_amount' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return HasMany<BookingSlot, $this>
     */
    public function bookingSlots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /**
     * @return HasMany<BookingSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Nilai booking: total harga yang dihitung di laporan, hanya untuk booking terkonfirmasi dan selesai. */
    public function reportedValue(): int
    {
        return in_array($this->status, self::CONFIRMED_STATUSES, true) ? $this->total_price : 0;
    }

    /**
     * Dana Midtrans yang harus dikembalikan: booking sudah ditutup, atau DP terbayar lebih dari sekali.
     */
    public function refundDue(): int
    {
        $verified = $this->payments->where('status', 'verified');
        $paidByMidtrans = (int) $verified->where('method', 'midtrans')->sum('amount');

        if ($paidByMidtrans === 0) {
            return 0;
        }

        if (in_array($this->status, ['dibatalkan', 'kedaluwarsa'], true)) {
            return $paidByMidtrans;
        }

        return max(0, (int) $verified->sum('amount') - $this->dp_amount);
    }
}

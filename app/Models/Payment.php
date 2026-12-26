<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    private const METHOD_LABELS = [
        'transfer' => 'Transfer bank',
        'ewallet' => 'E-wallet',
        'cash' => 'Tunai',
        'midtrans' => 'Midtrans',
    ];

    private const PAYMENT_TYPE_LABELS = [
        'bank_transfer' => 'transfer bank',
        'echannel' => 'Mandiri Bill',
        'permata' => 'Permata VA',
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'credit_card' => 'kartu',
        'cstore' => 'gerai ritel',
    ];

    protected $fillable = [
        'booking_id',
        'amount',
        'method',
        'proof_path',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Payment>  $query
     */
    public function scopePendingMidtrans(Builder $query): void
    {
        $query->where('method', 'midtrans')->where('status', 'pending');
    }

    public function isMidtrans(): bool
    {
        return $this->method === 'midtrans';
    }

    public function methodLabel(): string
    {
        $label = self::METHOD_LABELS[$this->method] ?? $this->method;

        if ($this->payment_type === null) {
            return $label;
        }

        $type = self::PAYMENT_TYPE_LABELS[$this->payment_type] ?? str_replace('_', ' ', $this->payment_type);

        return "{$label} ({$type})";
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

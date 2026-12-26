<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function create(User $user, Booking $booking): bool
    {
        return $user->isRole('customer') && (int) $booking->customer_id === (int) $user->id;
    }

    public function view(User $user, Payment $payment): bool
    {
        $payment->loadMissing([
            'booking.court' => fn ($query) => $query->withTrashed()->with('venue'),
        ]);

        if ($user->isRole('customer')) {
            return (int) $payment->booking?->customer_id === (int) $user->id;
        }

        if ($user->isRole('owner')) {
            return (int) $payment->booking?->court?->venue?->owner_id === (int) $user->id;
        }

        return $user->isRole('admin');
    }

    public function verify(User $user, Payment $payment): bool
    {
        // Pembayaran Midtrans hanya diverifikasi lewat status dari Midtrans.
        if (! $user->isRole('owner') || $payment->isMidtrans()) {
            return false;
        }

        $payment->loadMissing([
            'booking.court' => fn ($query) => $query->withTrashed()->with('venue'),
        ]);

        return (int) $payment->booking?->court?->venue?->owner_id === (int) $user->id;
    }

    public function reject(User $user, Payment $payment): bool
    {
        return $this->verify($user, $payment);
    }
}

<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('customer', 'owner', 'admin');
    }

    public function view(User $user, Booking $booking): bool
    {
        if ($user->isRole('customer')) {
            return (int) $booking->customer_id === (int) $user->id;
        }

        if ($user->isRole('owner')) {
            $booking->loadMissing(['court' => fn ($query) => $query->withTrashed()->with('venue')]);

            return (int) $booking->court?->venue?->owner_id === (int) $user->id;
        }

        return $user->isRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->isRole('customer');
    }

    public function uploadPayment(User $user, Booking $booking): bool
    {
        return $user->isRole('customer') && (int) $booking->customer_id === (int) $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isRole('customer')) {
            return (int) $booking->customer_id === (int) $user->id;
        }

        if ($user->isRole('owner')) {
            $booking->loadMissing(['court' => fn ($query) => $query->withTrashed()->with('venue')]);

            return (int) $booking->court?->venue?->owner_id === (int) $user->id;
        }

        return false;
    }

    public function complete(User $user, Booking $booking): bool
    {
        if ($user->isRole('owner')) {
            $booking->loadMissing(['court' => fn ($query) => $query->withTrashed()->with('venue')]);

            return (int) $booking->court?->venue?->owner_id === (int) $user->id;
        }

        return false;
    }
}

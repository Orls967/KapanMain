<?php

namespace App\Policies;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;

class CourtPolicy
{
    public function viewAny(User $user, ?Venue $venue = null): bool
    {
        if ($venue !== null) {
            return $user->isRole('owner') && (int) $venue->owner_id === (int) $user->id;
        }

        return $user->isRole('owner', 'admin');
    }

    public function view(User $user, Court $court): bool
    {
        return $user->isRole('owner') && (int) $court->venue?->owner_id === (int) $user->id;
    }

    public function create(User $user, ?Venue $venue = null): bool
    {
        if ($venue !== null) {
            return $user->isRole('owner') && (int) $venue->owner_id === (int) $user->id;
        }

        return $user->isRole('owner');
    }

    public function update(User $user, Court $court): bool
    {
        return $user->isRole('owner') && (int) $court->venue?->owner_id === (int) $user->id;
    }

    public function delete(User $user, Court $court): bool
    {
        return $user->isRole('owner') && (int) $court->venue?->owner_id === (int) $user->id;
    }
}


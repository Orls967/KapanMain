<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

class VenuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isRole('owner', 'admin');
    }

    public function view(User $user, Venue $venue): bool
    {
        return $user->isRole('admin')
            || ($user->isRole('owner') && (int) $venue->owner_id === (int) $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isRole('owner');
    }

    public function update(User $user, Venue $venue): bool
    {
        return $user->isRole('owner') && (int) $venue->owner_id === (int) $user->id;
    }
}


<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    public function view(User $user, Property $property): bool
    {
        // Public listings visible to all; non-public only to owner/admin
        if ($property->status === 'approved') {
            return true;
        }

        return $property->user_id === $user->id || $user->isAdmin();
    }

    public function update(User $user, Property $property): bool
    {
        return $property->user_id === $user->id || $user->isAdmin();
    }

    public function delete(User $user, Property $property): bool
    {
        return $property->user_id === $user->id || $user->isAdmin();
    }
}

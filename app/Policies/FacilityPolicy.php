<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;

class FacilityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('facilities.view') || $user->can('facilities.manage') || $user->can('facilities.book');
    }

    public function create(User $user): bool
    {
        return $user->can('facilities.manage');
    }

    public function update(User $user, Facility $facility): bool
    {
        return $user->can('facilities.manage');
    }

    public function delete(User $user, Facility $facility): bool
    {
        return $user->can('facilities.manage');
    }
}

<?php

namespace App\Policies;

use App\Models\TbmCollection;
use App\Models\User;

class TbmCollectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('facilities.view') || $user->can('facilities.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('facilities.manage');
    }

    public function update(User $user, TbmCollection $collection): bool
    {
        return $user->can('facilities.manage');
    }

    public function delete(User $user, TbmCollection $collection): bool
    {
        return $user->can('facilities.manage');
    }
}

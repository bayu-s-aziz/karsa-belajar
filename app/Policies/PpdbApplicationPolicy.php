<?php

namespace App\Policies;

use App\Models\PpdbApplication;
use App\Models\User;

class PpdbApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ppdb.view');
    }

    public function view(User $user, PpdbApplication $application): bool
    {
        return $user->can('ppdb.view');
    }

    public function createOffline(User $user): bool
    {
        return $user->can('ppdb.create_offline');
    }

    public function verify(User $user, PpdbApplication $application): bool
    {
        return $user->can('ppdb.verify');
    }

    public function convert(User $user, PpdbApplication $application): bool
    {
        return $user->can('ppdb.convert');
    }
}

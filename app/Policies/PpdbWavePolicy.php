<?php

namespace App\Policies;

use App\Models\PpdbWave;
use App\Models\User;

class PpdbWavePolicy
{
    public function manage(User $user): bool
    {
        return $user->can('ppdb.manage_waves');
    }

    public function update(User $user, PpdbWave $wave): bool
    {
        return $user->can('ppdb.manage_waves');
    }
}

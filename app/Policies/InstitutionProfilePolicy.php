<?php

namespace App\Policies;

use App\Models\InstitutionProfile;
use App\Models\User;

class InstitutionProfilePolicy
{
    public function view(User $user, InstitutionProfile $profile): bool
    {
        return $user->can('institution.view') || $user->can('institution.manage');
    }

    public function update(User $user, InstitutionProfile $profile): bool
    {
        return $user->can('institution.manage');
    }

    public function manageOfficialSeals(User $user, InstitutionProfile $profile): bool
    {
        return $user->can('private_documents.manage_official');
    }
}

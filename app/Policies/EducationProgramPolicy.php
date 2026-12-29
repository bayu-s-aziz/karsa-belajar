<?php

namespace App\Policies;

use App\Models\EducationProgram;
use App\Models\User;

class EducationProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('programs.manage') || $user->can('institution.view');
    }

    public function create(User $user): bool
    {
        return $user->can('programs.manage');
    }

    public function update(User $user, EducationProgram $program): bool
    {
        return $user->can('programs.manage');
    }

    public function delete(User $user, EducationProgram $program): bool
    {
        return $user->can('programs.manage');
    }
}

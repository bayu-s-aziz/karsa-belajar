<?php

namespace App\Policies;

use App\Models\StudyGroup;
use App\Models\User;

class StudyGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('study_groups.view');
    }

    public function create(User $user): bool
    {
        return $user->can('study_groups.manage');
    }

    public function update(User $user, StudyGroup $studyGroup): bool
    {
        return $user->can('study_groups.manage');
    }

    public function delete(User $user, StudyGroup $studyGroup): bool
    {
        return $user->can('study_groups.manage');
    }
}

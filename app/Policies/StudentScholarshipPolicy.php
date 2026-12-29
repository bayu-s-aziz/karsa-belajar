<?php

namespace App\Policies;

use App\Models\User;

class StudentScholarshipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('scholarships.view');
    }

    public function create(User $user): bool
    {
        return $user->can('scholarships.manage');
    }

    public function approve(User $user): bool
    {
        return $user->can('scholarships.approve');
    }
}

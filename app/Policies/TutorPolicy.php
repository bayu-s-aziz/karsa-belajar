<?php

namespace App\Policies;

use App\Models\Tutor;
use App\Models\User;

class TutorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tutors.view');
    }

    public function view(User $user, Tutor $tutor): bool
    {
        if ($user->can('tutors.view')) {
            return true;
        }

        return $tutor->user_id !== null && $tutor->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('tutors.manage');
    }

    public function update(User $user, Tutor $tutor): bool
    {
        return $user->can('tutors.manage');
    }

    public function delete(User $user, Tutor $tutor): bool
    {
        return $user->can('tutors.manage');
    }

    public function assign(User $user, Tutor $tutor): bool
    {
        return $user->can('tutors.assign');
    }
}

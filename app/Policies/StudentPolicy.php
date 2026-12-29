<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('students.view');
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->can('students.view')) {
            return true;
        }

        if ($student->user_id !== null && $student->user_id === $user->id) {
            return true;
        }

        return $student->guardians()->where('user_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('students.manage');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->can('students.manage');
    }

    public function mutateStatus(User $user, Student $student): bool
    {
        return $user->can('students.mutate_status');
    }
}

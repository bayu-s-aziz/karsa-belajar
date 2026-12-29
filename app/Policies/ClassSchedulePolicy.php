<?php

namespace App\Policies;

use App\Models\ClassSchedule;
use App\Models\User;

class ClassSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('schedules.view');
    }

    public function create(User $user): bool
    {
        return $user->can('schedules.manage');
    }

    public function update(User $user, ClassSchedule $schedule): bool
    {
        return $user->can('schedules.manage');
    }

    public function delete(User $user, ClassSchedule $schedule): bool
    {
        return $user->can('schedules.manage');
    }
}

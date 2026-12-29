<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use App\Models\User;

class TeachingJournalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance.monitor') || $user->hasRole(UserRole::Tutor->value);
    }

    public function view(User $user, TeachingJournal $journal): bool
    {
        if ($user->can('attendance.monitor')) {
            return true;
        }

        $journal->loadMissing('teachingAssignment.tutor');

        return $journal->teachingAssignment?->tutor?->user_id === $user->id;
    }

    public function createForAssignment(User $user, TeachingAssignment $assignment): bool
    {
        if ($user->can('schedules.manage')) {
            return true;
        }

        $assignment->loadMissing('tutor');

        return $assignment->tutor?->user_id === $user->id;
    }

    public function update(User $user, TeachingJournal $journal): bool
    {
        if ($user->can('schedules.manage')) {
            return true;
        }

        $journal->loadMissing('teachingAssignment.tutor');

        return $journal->teachingAssignment?->tutor?->user_id === $user->id;
    }
}

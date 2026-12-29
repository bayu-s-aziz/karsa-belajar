<?php

namespace App\Policies;

use App\Models\StudyGroup;
use App\Models\TeachingAssignment;
use App\Models\User;

class SubjectAssessmentPolicy
{
    public function manageForAssignment(User $user, TeachingAssignment $assignment): bool
    {
        if ($user->can('assessments.manage')) {
            return true;
        }

        $assignment->loadMissing('tutor');

        return $assignment->tutor?->user_id === $user->id;
    }

    public function manageHomeroomReport(User $user, StudyGroup $studyGroup): bool
    {
        if ($user->can('erapor.publish')) {
            return true;
        }

        $studyGroup->loadMissing('homeroomTutor');

        return $studyGroup->homeroomTutor?->user_id === $user->id;
    }
}

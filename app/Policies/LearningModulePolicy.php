<?php

namespace App\Policies;

use App\Models\LearningModule;
use App\Models\TeachingAssignment;
use App\Models\User;

class LearningModulePolicy
{
    public function manageForAssignment(User $user, TeachingAssignment $assignment): bool
    {
        if ($user->can('curriculum.manage')) {
            return true;
        }

        $assignment->loadMissing('tutor');

        return $assignment->tutor?->user_id === $user->id;
    }

    public function view(User $user, LearningModule $module): bool
    {
        if ($user->can('curriculum.view') || $user->can('schedules.view')) {
            return true;
        }

        $module->loadMissing('teachingAssignment.tutor');
        if ($module->teachingAssignment?->tutor?->user_id === $user->id) {
            return true;
        }

        if (! $module->is_published || ! $module->teachingAssignment) {
            return false;
        }

        return $this->userHasStudentInStudyGroup($user, $module->teachingAssignment->study_group_id);
    }

    public function update(User $user, LearningModule $module): bool
    {
        $module->loadMissing('teachingAssignment.tutor');

        return $module->teachingAssignment !== null
            && $this->manageForAssignment($user, $module->teachingAssignment);
    }

    public function delete(User $user, LearningModule $module): bool
    {
        return $this->update($user, $module);
    }

    private function userHasStudentInStudyGroup(User $user, int $studyGroupId): bool
    {
        if ($user->student && $user->student->current_study_group_id === $studyGroupId) {
            return true;
        }

        return $user->guardianLinks()
            ->whereHas('student', fn ($q) => $q->where('current_study_group_id', $studyGroupId))
            ->exists();
    }
}

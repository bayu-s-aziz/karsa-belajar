<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\LearningAssignment;
use App\Models\TeachingAssignment;
use App\Models\User;

class LearningAssignmentPolicy
{
    public function manageForAssignment(User $user, TeachingAssignment $assignment): bool
    {
        if ($user->can('curriculum.manage')) {
            return true;
        }

        $assignment->loadMissing('tutor');

        return $assignment->tutor?->user_id === $user->id;
    }

    public function view(User $user, LearningAssignment $learningAssignment): bool
    {
        if ($user->can('curriculum.view') || $user->can('schedules.view')) {
            return true;
        }

        $learningAssignment->loadMissing('teachingAssignment.tutor');
        if ($learningAssignment->teachingAssignment?->tutor?->user_id === $user->id) {
            return true;
        }

        if (! $learningAssignment->is_published || ! $learningAssignment->teachingAssignment) {
            return false;
        }

        return $this->userHasStudentInStudyGroup($user, $learningAssignment->teachingAssignment->study_group_id);
    }

    public function update(User $user, LearningAssignment $learningAssignment): bool
    {
        $learningAssignment->loadMissing('teachingAssignment.tutor');

        return $learningAssignment->teachingAssignment !== null
            && $this->manageForAssignment($user, $learningAssignment->teachingAssignment);
    }

    public function delete(User $user, LearningAssignment $learningAssignment): bool
    {
        return $this->update($user, $learningAssignment);
    }

    public function grade(User $user, LearningAssignment $learningAssignment): bool
    {
        return $this->update($user, $learningAssignment);
    }

    public function submit(User $user, LearningAssignment $learningAssignment): bool
    {
        if (! $user->hasRole(UserRole::WargaBelajar->value)) {
            return false;
        }

        $student = $user->student;
        $learningAssignment->loadMissing('teachingAssignment');

        if (! $student || ! $learningAssignment->is_published || ! $learningAssignment->teachingAssignment) {
            return false;
        }

        return $student->status === 'aktif'
            && $student->current_study_group_id === $learningAssignment->teachingAssignment->study_group_id;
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

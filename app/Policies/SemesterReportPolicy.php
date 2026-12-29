<?php

namespace App\Policies;

use App\Models\SemesterReport;
use App\Models\User;

class SemesterReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('erapor.view');
    }

    public function publish(User $user): bool
    {
        return $user->can('erapor.publish');
    }

    public function revoke(User $user, SemesterReport $report): bool
    {
        return $user->can('erapor.publish');
    }

    public function downloadPdf(User $user, SemesterReport $report): bool
    {
        if ($user->can('erapor.view')) {
            return true;
        }

        $report->loadMissing(['studyGroup.homeroomTutor', 'student']);

        if ($report->studyGroup?->homeroomTutor?->user_id === $user->id) {
            return true;
        }

        if ($report->status !== 'terbit' || ! $report->student) {
            return false;
        }

        if ($report->student->user_id === $user->id) {
            return true;
        }

        return $report->student->guardians()->where('user_id', $user->id)->exists();
    }
}

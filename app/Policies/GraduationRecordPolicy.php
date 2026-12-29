<?php

namespace App\Policies;

use App\Models\GraduationRecord;
use App\Models\User;

class GraduationRecordPolicy
{
    public function manage(User $user): bool
    {
        return $user->can('graduation.manage');
    }

    public function downloadPdf(User $user, GraduationRecord $record): bool
    {
        if ($user->can('graduation.manage') || $user->can('erapor.view')) {
            return true;
        }

        if ($record->decision !== 'lulus') {
            return false;
        }

        $record->loadMissing('student');
        if (! $record->student) {
            return false;
        }

        if ($record->student->user_id === $user->id) {
            return true;
        }

        return $record->student->guardians()->where('user_id', $user->id)->exists();
    }
}

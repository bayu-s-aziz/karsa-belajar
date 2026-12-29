<?php

namespace App\Policies;

use App\Models\OfficialLetter;
use App\Models\User;

class OfficialLetterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('letters.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('letters.manage');
    }

    public function downloadPdf(User $user, OfficialLetter $letter): bool
    {
        if ($user->can('letters.view')) {
            return true;
        }

        if ($letter->status !== 'terbit') {
            return false;
        }

        if ($letter->recipient_student_id !== null) {
            $letter->loadMissing('recipientStudent');
            $student = $letter->recipientStudent;

            if ($student) {
                if ($student->user_id === $user->id) {
                    return true;
                }

                if ($student->guardians()->where('user_id', $user->id)->exists()) {
                    return true;
                }
            }
        }

        if ($letter->recipient_tutor_id !== null) {
            $letter->loadMissing('recipientTutor');

            if ($letter->recipientTutor?->user_id === $user->id) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Policies;

use App\Models\StudentPayment;
use App\Models\User;

class StudentPaymentPolicy
{
    public function downloadReceipt(User $user, StudentPayment $payment): bool
    {
        if ($user->can('finance.view')) {
            return true;
        }

        if ($payment->status !== 'sah') {
            return false;
        }

        $payment->loadMissing('student');
        if (! $payment->student) {
            return false;
        }

        if ($payment->student->user_id === $user->id) {
            return true;
        }

        return $payment->student->guardians()->where('user_id', $user->id)->exists();
    }
}

<?php

namespace App\Policies;

use App\Models\PublicInquiry;
use App\Models\User;

class PublicInquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inquiries.manage');
    }

    public function update(User $user, PublicInquiry $inquiry): bool
    {
        return $user->can('inquiries.manage');
    }

    public function delete(User $user, PublicInquiry $inquiry): bool
    {
        return $user->can('inquiries.manage');
    }
}

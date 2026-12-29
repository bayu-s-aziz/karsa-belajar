<?php

namespace App\Policies;

use App\Models\FacilityBooking;
use App\Models\User;

class FacilityBookingPolicy
{
    public function create(User $user): bool
    {
        return $user->can('facilities.book') || $user->can('facilities.manage');
    }

    public function approve(User $user, FacilityBooking $booking): bool
    {
        return $user->can('facilities.approve_booking');
    }

    public function cancel(User $user, FacilityBooking $booking): bool
    {
        return $booking->booked_by === $user->id || $user->can('facilities.approve_booking');
    }
}

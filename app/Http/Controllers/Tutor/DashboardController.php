<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\CmsEvent;
use App\Models\FacilityBooking;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tutor = $user->tutor;

        $upcomingEvents = CmsEvent::query()
            ->where('status', 'terbit')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(5)
            ->get(['id', 'title', 'location', 'learning_mode', 'starts_at', 'ends_at'])
            ->map(static fn (CmsEvent $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'location' => $event->location,
                'learning_mode' => $event->learning_mode,
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at->toIso8601String(),
            ]);

        $myBookings = FacilityBooking::query()
            ->where('booked_by', $user->id)
            ->with('facility:id,name,code')
            ->latest('starts_at')
            ->limit(5)
            ->get()
            ->map(static fn (FacilityBooking $booking): array => [
                'id' => $booking->id,
                'facility_name' => $booking->facility?->name ?? '-',
                'purpose' => $booking->purpose,
                'starts_at' => $booking->starts_at->toIso8601String(),
                'ends_at' => $booking->ends_at->toIso8601String(),
                'status' => $booking->status,
            ]);

        return Inertia::render('tutor/Dashboard', [
            'tutorProfile' => $tutor ? [
                'display_name' => $tutor->displayName(),
                'employee_number' => $tutor->employee_number,
                'nuptk' => $tutor->nuptk,
                'specialization' => $tutor->specialization,
                'highest_education' => $tutor->highest_education,
                'major' => $tutor->major,
                'is_certified' => $tutor->is_certified,
                'employment_status' => $tutor->employment_status,
                'show_on_public_web' => $tutor->show_on_public_web,
            ] : null,
            'upcomingEvents' => $upcomingEvents,
            'myBookings' => $myBookings,
        ]);
    }
}

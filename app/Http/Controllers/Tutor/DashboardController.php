<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\ClassSchedule;
use App\Models\CmsEvent;
use App\Models\FacilityBooking;
use App\Models\OfficialLetter;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tutor = $user->tutor;
        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();

        $homeroomStudyGroups = [];
        $teachingAssignments = [];
        $assignedStudents = [];
        $weeklySchedules = [];
        $gradingProgress = [];
        $assignmentLetters = [];
        $journalsRecordedCount = 0;
        $pendingSubmissionsCount = 0;
        $totalWeeklyHours = 0.0;

        if ($tutor) {
            $homeroomCollection = StudyGroup::query()
                ->where('homeroom_tutor_id', $tutor->id)
                ->where('is_active', true)
                ->with(['educationProgram:id,name', 'programLevel:id,name'])
                ->withCount('activeStudents')
                ->orderBy('name')
                ->get();

            $homeroomStudyGroups = $homeroomCollection->map(static fn (StudyGroup $group): array => [
                'id' => $group->id,
                'code' => $group->code,
                'name' => $group->name,
                'program_name' => $group->educationProgram?->name ?? '-',
                'level_name' => $group->programLevel?->name ?? '-',
                'default_learning_mode' => $group->default_learning_mode,
                'active_students_count' => (int) $group->active_students_count,
                'capacity' => $group->capacity,
            ])->all();

            $assignmentCollection = TeachingAssignment::query()
                ->where('tutor_id', $tutor->id)
                ->where('is_active', true)
                ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                ->with([
                    'studyGroup:id,name,code,education_program_id',
                    'studyGroup.educationProgram:id,name',
                    'subject:id,code,name,group_category',
                ])
                ->orderBy('study_group_id')
                ->get();

            $totalWeeklyHours = round((float) $assignmentCollection->sum('planned_weekly_hours'), 2);
            $myAssignmentIds = $assignmentCollection->pluck('id')->all();

            if ($myAssignmentIds !== []) {
                $journalsRecordedCount = TeachingJournal::query()
                    ->whereIn('teaching_assignment_id', $myAssignmentIds)
                    ->count();

                $pendingSubmissionsCount = AssignmentSubmission::query()
                    ->where('status', 'dikumpulkan')
                    ->whereHas('learningAssignment', fn ($q) => $q->whereIn('teaching_assignment_id', $myAssignmentIds))
                    ->count();

                $weeklySchedules = ClassSchedule::query()
                    ->whereIn('teaching_assignment_id', $myAssignmentIds)
                    ->where('is_active', true)
                    ->with([
                        'facility:id,name',
                        'teachingAssignment.studyGroup:id,name',
                        'teachingAssignment.subject:id,name,code',
                    ])
                    ->orderBy('day_of_week')
                    ->orderBy('starts_time')
                    ->limit(6)
                    ->get()
                    ->map(static fn (ClassSchedule $s): array => [
                        'id' => $s->id,
                        'teaching_assignment_id' => $s->teaching_assignment_id,
                        'day_name' => ClassSchedule::dayName($s->day_of_week),
                        'starts_time' => substr((string) $s->starts_time, 0, 5),
                        'ends_time' => substr((string) $s->ends_time, 0, 5),
                        'learning_mode' => $s->learning_mode,
                        'facility_name' => $s->facility?->name,
                        'study_group_name' => $s->teachingAssignment?->studyGroup?->name ?? '-',
                        'subject_name' => $s->teachingAssignment?->subject?->name ?? '-',
                    ])->all();

                $groupIdsForProgress = $assignmentCollection->pluck('study_group_id')->unique()->values()->all();
                $studentCountsByGroup = Student::query()
                    ->where('status', 'aktif')
                    ->whereIn('current_study_group_id', $groupIdsForProgress)
                    ->selectRaw('current_study_group_id, COUNT(*) as total')
                    ->groupBy('current_study_group_id')
                    ->pluck('total', 'current_study_group_id')
                    ->all();

                $gradedCountsByAssignment = SubjectAssessment::query()
                    ->whereIn('teaching_assignment_id', $myAssignmentIds)
                    ->whereNotNull('final_score')
                    ->selectRaw('teaching_assignment_id, COUNT(*) as total')
                    ->groupBy('teaching_assignment_id')
                    ->pluck('total', 'teaching_assignment_id')
                    ->all();

                $gradingProgress = $assignmentCollection->map(static function (TeachingAssignment $ta) use ($studentCountsByGroup, $gradedCountsByAssignment): array {
                    $studentsTotal = (int) ($studentCountsByGroup[$ta->study_group_id] ?? 0);
                    $gradedCount = min($studentsTotal, (int) ($gradedCountsByAssignment[$ta->id] ?? 0));

                    return [
                        'teaching_assignment_id' => $ta->id,
                        'study_group_name' => $ta->studyGroup?->name ?? '-',
                        'subject_name' => $ta->subject?->name ?? '-',
                        'students_count' => $studentsTotal,
                        'graded_count' => $gradedCount,
                        'completion_pct' => $studentsTotal > 0 ? round(($gradedCount / $studentsTotal) * 100, 1) : 0.0,
                        'gradebook_url' => route('tutor.assessments.gradebook', $ta),
                    ];
                })->all();
            }

            $assignmentLetters = OfficialLetter::query()
                ->where('recipient_tutor_id', $tutor->id)
                ->where('status', 'terbit')
                ->with('verification:id,verification_code')
                ->orderByDesc('issued_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->map(static fn (OfficialLetter $letter): array => [
                    'id' => $letter->id,
                    'letter_number' => $letter->letter_number,
                    'subject' => $letter->subject,
                    'issued_date' => $letter->issued_date->toDateString(),
                    'verification_code' => $letter->verification?->verification_code,
                    'pdf_url' => route('tutor.letters.pdf', $letter),
                ])->all();

            $teachingAssignments = $assignmentCollection->map(static fn (TeachingAssignment $item): array => [
                'id' => $item->id,
                'study_group_id' => $item->study_group_id,
                'study_group_name' => $item->studyGroup?->name ?? '-',
                'program_name' => $item->studyGroup?->educationProgram?->name ?? '-',
                'subject_code' => $item->subject?->code ?? '-',
                'subject_name' => $item->subject?->name ?? '-',
                'subject_category' => $item->subject?->group_category ?? 'umum',
                'skk_weight' => $item->skk_weight,
                'planned_weekly_hours' => (float) $item->planned_weekly_hours,
                'learning_mode' => $item->learning_mode,
            ])->all();

            $studyGroupIds = $homeroomCollection->pluck('id')
                ->merge($assignmentCollection->pluck('study_group_id'))
                ->unique()
                ->values();

            if ($studyGroupIds->isNotEmpty()) {
                $assignedStudents = Student::query()
                    ->where('status', 'aktif')
                    ->whereIn('current_study_group_id', $studyGroupIds)
                    ->with(['currentStudyGroup:id,name', 'educationProgram:id,name'])
                    ->orderBy('current_study_group_id')
                    ->orderBy('full_name')
                    ->get(['id', 'nis_local', 'full_name', 'gender', 'preferred_learning_mode', 'current_study_group_id', 'education_program_id'])
                    ->map(static fn (Student $student): array => [
                        'id' => $student->id,
                        'nis_local' => $student->nis_local,
                        'full_name' => $student->full_name,
                        'gender' => $student->gender,
                        'preferred_learning_mode' => $student->preferred_learning_mode,
                        'study_group_name' => $student->currentStudyGroup?->name ?? '-',
                        'program_name' => $student->educationProgram?->name ?? '-',
                    ])->all();
            }
        }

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
            'activeSemesterLabel' => $activeSemester
                ? ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name
                : null,
            'totalWeeklyHours' => $totalWeeklyHours,
            'journalsRecordedCount' => $journalsRecordedCount,
            'pendingSubmissionsCount' => $pendingSubmissionsCount,
            'weeklySchedules' => $weeklySchedules,
            'gradingProgress' => $gradingProgress,
            'assignmentLetters' => $assignmentLetters,
            'homeroomStudyGroups' => $homeroomStudyGroups,
            'teachingAssignments' => $teachingAssignments,
            'assignedStudents' => $assignedStudents,
            'upcomingEvents' => $upcomingEvents,
            'myBookings' => $myBookings,
        ]);
    }
}

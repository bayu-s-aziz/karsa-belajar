<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\Semester;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $tutor = $request->user()->tutor;
        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();

        $schedules = $tutor
            ? ClassSchedule::query()
                ->where('is_active', true)
                ->whereHas('teachingAssignment', fn ($q) => $q
                    ->where('tutor_id', $tutor->id)
                    ->where('is_active', true)
                    ->when($activeSemester, fn ($sub) => $sub->where('semester_id', $activeSemester->id)))
                ->with([
                    'facility:id,code,name',
                    'teachingAssignment' => fn ($q) => $q->with([
                        'studyGroup' => fn ($sg) => $sg
                            ->with('educationProgram:id,name')
                            ->withCount('activeStudents'),
                        'subject:id,code,name,group_category',
                    ]),
                ])
                ->orderBy('day_of_week')
                ->orderBy('starts_time')
                ->get()
                ->map(static fn (ClassSchedule $item): array => [
                    'id' => $item->id,
                    'teaching_assignment_id' => $item->teaching_assignment_id,
                    'day_of_week' => $item->day_of_week,
                    'day_name' => ClassSchedule::dayName($item->day_of_week),
                    'starts_time' => substr((string) $item->starts_time, 0, 5),
                    'ends_time' => substr((string) $item->ends_time, 0, 5),
                    'learning_mode' => $item->learning_mode,
                    'facility_name' => $item->facility?->name,
                    'meeting_url_or_location' => $item->meeting_url_or_location,
                    'notes' => $item->notes,
                    'study_group_name' => $item->teachingAssignment?->studyGroup?->name ?? '-',
                    'program_name' => $item->teachingAssignment?->studyGroup?->educationProgram?->name ?? '-',
                    'active_students_count' => (int) ($item->teachingAssignment?->studyGroup?->active_students_count ?? 0),
                    'subject_code' => $item->teachingAssignment?->subject?->code ?? '-',
                    'subject_name' => $item->teachingAssignment?->subject?->name ?? '-',
                    'skk_weight' => $item->teachingAssignment?->skk_weight ?? 0,
                ])->all()
            : [];

        return Inertia::render('tutor/Schedules/Index', [
            'activeSemesterLabel' => $activeSemester
                ? ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name
                : null,
            'schedules' => $schedules,
        ]);
    }
}

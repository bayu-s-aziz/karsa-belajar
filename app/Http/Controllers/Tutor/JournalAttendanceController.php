<?php

namespace App\Http\Controllers\Tutor;

use App\Actions\Academic\RecordTeachingJournalAndAttendanceAction;
use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class JournalAttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $tutor = $request->user()->tutor;
        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();
        $assignmentId = $request->integer('teaching_assignment_id');

        $assignments = $tutor
            ? TeachingAssignment::query()
                ->where('tutor_id', $tutor->id)
                ->where('is_active', true)
                ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                ->with(['studyGroup:id,name,code', 'subject:id,code,name'])
                ->orderBy('study_group_id')
                ->get()
                ->map(static fn (TeachingAssignment $a): array => [
                    'id' => $a->id,
                    'label' => ($a->subject?->name ?? '-').' — '.($a->studyGroup?->name ?? '-'),
                    'study_group_name' => $a->studyGroup?->name ?? '-',
                    'subject_name' => $a->subject?->name ?? '-',
                    'learning_mode' => $a->learning_mode,
                ])->all()
            : [];

        $assignmentIds = array_column($assignments, 'id');

        $journals = $assignmentIds !== []
            ? TeachingJournal::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->when($assignmentId > 0, fn ($q) => $q->where('teaching_assignment_id', $assignmentId))
                ->with([
                    'teachingAssignment' => fn ($q) => $q->with([
                        'studyGroup:id,name,code',
                        'subject:id,code,name',
                    ]),
                ])
                ->orderByDesc('session_date')
                ->orderByDesc('meeting_number')
                ->paginate(15)
                ->withQueryString()
                ->through(static fn (TeachingJournal $j): array => [
                    'id' => $j->id,
                    'teaching_assignment_id' => $j->teaching_assignment_id,
                    'meeting_number' => $j->meeting_number,
                    'session_date' => $j->session_date->toDateString(),
                    'starts_time' => $j->starts_time ? substr((string) $j->starts_time, 0, 5) : null,
                    'ends_time' => $j->ends_time ? substr((string) $j->ends_time, 0, 5) : null,
                    'learning_mode' => $j->learning_mode,
                    'duration_hours' => (float) $j->duration_hours,
                    'topic' => $j->topic,
                    'activity_summary' => $j->activity_summary,
                    'study_group_name' => $j->teachingAssignment?->studyGroup?->name ?? '-',
                    'subject_name' => $j->teachingAssignment?->subject?->name ?? '-',
                    'present_count' => $j->present_count,
                    'excused_count' => $j->excused_count,
                    'sick_count' => $j->sick_count,
                    'absent_count' => $j->absent_count,
                ])
            : TeachingJournal::query()->whereRaw('1 = 0')->paginate(15);

        $totalRealizedHours = $assignmentIds !== []
            ? round((float) TeachingJournal::query()->whereIn('teaching_assignment_id', $assignmentIds)->sum('duration_hours'), 2)
            : 0.0;

        return Inertia::render('tutor/Journals/Index', [
            'activeSemesterLabel' => $activeSemester
                ? ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name
                : null,
            'assignments' => $assignments,
            'journals' => $journals,
            'totalRealizedHours' => $totalRealizedHours,
            'filters' => [
                'teaching_assignment_id' => $assignmentId ?: '',
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $tutor = $request->user()->tutor;
        $activeSemester = Semester::query()->where('is_active', true)->first();

        $myAssignments = $tutor
            ? TeachingAssignment::query()
                ->where('tutor_id', $tutor->id)
                ->where('is_active', true)
                ->when($activeSemester, fn ($q) => $q->where('semester_id', $activeSemester->id))
                ->with(['studyGroup:id,name,code', 'subject:id,code,name', 'schedules' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('study_group_id')
                ->get()
            : collect();

        $requestedAssignmentId = $request->integer('teaching_assignment_id');
        if ($requestedAssignmentId > 0) {
            $requestedAssignment = TeachingAssignment::query()->with(['tutor', 'studyGroup', 'subject', 'schedules'])->findOrFail($requestedAssignmentId);
            Gate::authorize('createForAssignment', [TeachingJournal::class, $requestedAssignment]);
            $selectedAssignment = $requestedAssignment;
        } else {
            $selectedAssignment = $myAssignments->first();
        }

        $selectedSchedule = null;
        $requestedScheduleId = $request->integer('class_schedule_id');
        if ($selectedAssignment && $requestedScheduleId > 0) {
            $selectedSchedule = ClassSchedule::query()
                ->where('teaching_assignment_id', $selectedAssignment->id)
                ->find($requestedScheduleId);
        }

        $nextMeetingNumber = $selectedAssignment
            ? ((int) TeachingJournal::query()->where('teaching_assignment_id', $selectedAssignment->id)->max('meeting_number') + 1)
            : 1;

        $students = $selectedAssignment
            ? Student::query()
                ->where('current_study_group_id', $selectedAssignment->study_group_id)
                ->where('status', 'aktif')
                ->orderBy('full_name')
                ->get(['id', 'nis_local', 'full_name', 'gender', 'preferred_learning_mode'])
                ->map(static fn (Student $s): array => [
                    'student_id' => $s->id,
                    'nis_local' => $s->nis_local,
                    'full_name' => $s->full_name,
                    'gender' => $s->gender,
                    'preferred_learning_mode' => $s->preferred_learning_mode,
                    'status' => 'hadir',
                    'note' => '',
                ])->all()
            : [];

        return Inertia::render('tutor/Journals/Form', [
            'mode' => 'create',
            'journal' => null,
            'assignments' => $myAssignments->map(static fn (TeachingAssignment $a): array => [
                'id' => $a->id,
                'label' => ($a->subject?->name ?? '-').' — '.($a->studyGroup?->name ?? '-'),
                'learning_mode' => $a->learning_mode === 'campuran' ? 'tutorial' : $a->learning_mode,
                'schedules' => $a->schedules->map(static fn (ClassSchedule $s): array => [
                    'id' => $s->id,
                    'label' => ClassSchedule::dayName($s->day_of_week).' '.substr((string) $s->starts_time, 0, 5).'–'.substr((string) $s->ends_time, 0, 5),
                    'starts_time' => substr((string) $s->starts_time, 0, 5),
                    'ends_time' => substr((string) $s->ends_time, 0, 5),
                    'learning_mode' => $s->learning_mode,
                ])->all(),
            ])->all(),
            'selectedAssignmentId' => $selectedAssignment?->id,
            'selectedScheduleId' => $selectedSchedule?->id,
            'defaultValues' => [
                'meeting_number' => $nextMeetingNumber,
                'session_date' => now()->toDateString(),
                'starts_time' => $selectedSchedule ? substr((string) $selectedSchedule->starts_time, 0, 5) : '18:30',
                'ends_time' => $selectedSchedule ? substr((string) $selectedSchedule->ends_time, 0, 5) : '20:30',
                'learning_mode' => $selectedSchedule?->learning_mode
                    ?? ($selectedAssignment && $selectedAssignment->learning_mode !== 'campuran'
                        ? $selectedAssignment->learning_mode
                        : 'tutorial'),
                'duration_hours' => '2.0',
            ],
            'roster' => $students,
        ]);
    }

    public function store(
        Request $request,
        RecordTeachingJournalAndAttendanceAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'class_schedule_id' => ['nullable', 'integer', 'exists:class_schedules,id'],
            'meeting_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'session_date' => ['required', 'date'],
            'starts_time' => ['nullable', 'date_format:H:i'],
            'ends_time' => ['nullable', 'date_format:H:i'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'duration_hours' => ['required', 'numeric', 'min:0.5', 'max:12'],
            'topic' => ['required', 'string', 'min:3', 'max:200'],
            'activity_summary' => ['required', 'string', 'min:5', 'max:3000'],
            'obstacles_notes' => ['nullable', 'string', 'max:1500'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'attendances.*.status' => ['required', 'string', 'in:hadir,izin,sakit,alfa'],
            'attendances.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $assignment = TeachingAssignment::query()->with('tutor')->findOrFail($validated['teaching_assignment_id']);
        Gate::authorize('createForAssignment', [TeachingJournal::class, $assignment]);

        $journal = $action->execute($assignment, $request->user(), $validated);

        return redirect()
            ->route('tutor.journals.index', ['teaching_assignment_id' => $assignment->id])
            ->with('success', "Jurnal Pertemuan ke-{$journal->meeting_number} dan presensi {$journal->present_count} WB Hadir berhasil disimpan.");
    }

    public function edit(TeachingJournal $journal): Response
    {
        Gate::authorize('update', $journal);

        $journal->load([
            'teachingAssignment' => fn ($q) => $q->with([
                'studyGroup:id,name,code',
                'subject:id,code,name',
                'schedules' => fn ($sq) => $sq->where('is_active', true),
            ]),
            'attendances.student:id,nis_local,full_name,gender,preferred_learning_mode',
        ]);

        $assignment = $journal->teachingAssignment;
        $existingMap = $journal->attendances->keyBy('student_id');

        $activeStudents = Student::query()
            ->where('current_study_group_id', $assignment->study_group_id)
            ->where('status', 'aktif')
            ->orderBy('full_name')
            ->get(['id', 'nis_local', 'full_name', 'gender', 'preferred_learning_mode']);

        $roster = $activeStudents->map(static function (Student $s) use ($existingMap): array {
            $att = $existingMap->get($s->id);

            return [
                'student_id' => $s->id,
                'nis_local' => $s->nis_local,
                'full_name' => $s->full_name,
                'gender' => $s->gender,
                'preferred_learning_mode' => $s->preferred_learning_mode,
                'status' => $att?->status ?? 'hadir',
                'note' => $att?->note ?? '',
            ];
        })->all();

        return Inertia::render('tutor/Journals/Form', [
            'mode' => 'edit',
            'journal' => [
                'id' => $journal->id,
                'teaching_assignment_id' => $journal->teaching_assignment_id,
                'class_schedule_id' => $journal->class_schedule_id,
                'meeting_number' => $journal->meeting_number,
                'session_date' => $journal->session_date->toDateString(),
                'starts_time' => $journal->starts_time ? substr((string) $journal->starts_time, 0, 5) : '',
                'ends_time' => $journal->ends_time ? substr((string) $journal->ends_time, 0, 5) : '',
                'learning_mode' => $journal->learning_mode,
                'duration_hours' => (string) $journal->duration_hours,
                'topic' => $journal->topic,
                'activity_summary' => $journal->activity_summary,
                'obstacles_notes' => $journal->obstacles_notes ?? '',
            ],
            'assignments' => [[
                'id' => $assignment->id,
                'label' => ($assignment->subject?->name ?? '-').' — '.($assignment->studyGroup?->name ?? '-'),
                'learning_mode' => $assignment->learning_mode === 'campuran' ? 'tutorial' : $assignment->learning_mode,
                'schedules' => $assignment->schedules->map(static fn (ClassSchedule $s): array => [
                    'id' => $s->id,
                    'label' => ClassSchedule::dayName($s->day_of_week).' '.substr((string) $s->starts_time, 0, 5).'–'.substr((string) $s->ends_time, 0, 5),
                    'starts_time' => substr((string) $s->starts_time, 0, 5),
                    'ends_time' => substr((string) $s->ends_time, 0, 5),
                    'learning_mode' => $s->learning_mode,
                ])->all(),
            ]],
            'selectedAssignmentId' => $assignment->id,
            'selectedScheduleId' => $journal->class_schedule_id,
            'defaultValues' => [
                'meeting_number' => $journal->meeting_number,
                'session_date' => $journal->session_date->toDateString(),
                'starts_time' => $journal->starts_time ? substr((string) $journal->starts_time, 0, 5) : '',
                'ends_time' => $journal->ends_time ? substr((string) $journal->ends_time, 0, 5) : '',
                'learning_mode' => $journal->learning_mode,
                'duration_hours' => (string) $journal->duration_hours,
            ],
            'roster' => $roster,
        ]);
    }

    public function update(
        Request $request,
        TeachingJournal $journal,
        RecordTeachingJournalAndAttendanceAction $action,
    ): RedirectResponse {
        Gate::authorize('update', $journal);

        $validated = $request->validate([
            'class_schedule_id' => ['nullable', 'integer', 'exists:class_schedules,id'],
            'meeting_number' => ['required', 'integer', 'min:1', 'max:200'],
            'session_date' => ['required', 'date'],
            'starts_time' => ['nullable', 'date_format:H:i'],
            'ends_time' => ['nullable', 'date_format:H:i'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'duration_hours' => ['required', 'numeric', 'min:0.5', 'max:12'],
            'topic' => ['required', 'string', 'min:3', 'max:200'],
            'activity_summary' => ['required', 'string', 'min:5', 'max:3000'],
            'obstacles_notes' => ['nullable', 'string', 'max:1500'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'attendances.*.status' => ['required', 'string', 'in:hadir,izin,sakit,alfa'],
            'attendances.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $journal->loadMissing('teachingAssignment');
        $action->execute($journal->teachingAssignment, $request->user(), $validated, $journal);

        return redirect()
            ->route('tutor.journals.index', ['teaching_assignment_id' => $journal->teaching_assignment_id])
            ->with('success', "Jurnal Pertemuan ke-{$journal->meeting_number} dan data presensi berhasil diperbarui.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Academic\UpsertClassScheduleAction;
use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\Facility;
use App\Models\Semester;
use App\Models\StudyGroup;
use App\Models\TeachingAssignment;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClassScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ClassSchedule::class);

        $semesters = Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get();

        $semesterId = $request->integer('semester_id');
        $selectedSemester = $semesterId > 0
            ? $semesters->firstWhere('id', $semesterId)
            : $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $activeSemesterId = $selectedSemester?->id;

        $studyGroupId = $request->integer('study_group_id');
        $tutorId = $request->integer('tutor_id');
        $learningMode = trim((string) $request->string('modus', ''));
        $dayOfWeek = $request->integer('hari');

        $schedules = ClassSchedule::query()
            ->with([
                'facility:id,code,name',
                'teachingAssignment' => fn ($q) => $q->with([
                    'studyGroup:id,code,name,education_program_id',
                    'studyGroup.educationProgram:id,name',
                    'subject:id,code,name,group_category',
                    'tutor:id,full_name,front_title,back_title',
                ]),
            ])
            ->when($activeSemesterId, fn ($q) => $q->whereHas('teachingAssignment', fn ($sub) => $sub->where('semester_id', $activeSemesterId)))
            ->when($studyGroupId > 0, fn ($q) => $q->whereHas('teachingAssignment', fn ($sub) => $sub->where('study_group_id', $studyGroupId)))
            ->when($tutorId > 0, fn ($q) => $q->whereHas('teachingAssignment', fn ($sub) => $sub->where('tutor_id', $tutorId)))
            ->when(in_array($learningMode, ['tatap_muka', 'tutorial', 'mandiri'], true), fn ($q) => $q->where('learning_mode', $learningMode))
            ->when($dayOfWeek >= 1 && $dayOfWeek <= 7, fn ($q) => $q->where('day_of_week', $dayOfWeek))
            ->orderBy('day_of_week')
            ->orderBy('starts_time')
            ->get()
            ->map(static fn (ClassSchedule $item): array => [
                'id' => $item->id,
                'teaching_assignment_id' => $item->teaching_assignment_id,
                'facility_id' => $item->facility_id,
                'facility_name' => $item->facility?->name,
                'day_of_week' => $item->day_of_week,
                'day_name' => ClassSchedule::dayName($item->day_of_week),
                'starts_time' => substr((string) $item->starts_time, 0, 5),
                'ends_time' => substr((string) $item->ends_time, 0, 5),
                'learning_mode' => $item->learning_mode,
                'meeting_url_or_location' => $item->meeting_url_or_location ?? '',
                'notes' => $item->notes ?? '',
                'is_active' => $item->is_active,
                'study_group_name' => $item->teachingAssignment?->studyGroup?->name ?? '-',
                'program_name' => $item->teachingAssignment?->studyGroup?->educationProgram?->name ?? '-',
                'subject_code' => $item->teachingAssignment?->subject?->code ?? '-',
                'subject_name' => $item->teachingAssignment?->subject?->name ?? '-',
                'skk_weight' => $item->teachingAssignment?->skk_weight ?? 0,
                'tutor_name' => $item->teachingAssignment?->tutor?->displayName() ?? '-',
            ]);

        $teachingAssignments = TeachingAssignment::query()
            ->where('is_active', true)
            ->when($activeSemesterId, fn ($q) => $q->where('semester_id', $activeSemesterId))
            ->with([
                'studyGroup:id,code,name',
                'subject:id,code,name',
                'tutor:id,full_name,front_title,back_title',
            ])
            ->orderBy('study_group_id')
            ->get()
            ->map(static fn (TeachingAssignment $a): array => [
                'id' => $a->id,
                'label' => ($a->studyGroup?->name ?? '-').' — '.($a->subject?->name ?? '-').' ('.($a->tutor?->displayName() ?? '-').')',
                'learning_mode' => $a->learning_mode,
            ])->all();

        $facilities = Facility::query()
            ->whereIn('category', ['ruang_belajar', 'bengkel_keterampilan', 'tbm'])
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'capacity']);

        return Inertia::render('admin/Academic/Schedules', [
            'schedules' => $schedules,
            'teachingAssignments' => $teachingAssignments,
            'facilities' => $facilities,
            'semesters' => $semesters->map(static fn (Semester $s): array => [
                'id' => $s->id,
                'label' => ($s->academicYear?->name ?? '').' — '.$s->name,
                'is_active' => $s->is_active,
            ])->all(),
            'studyGroups' => StudyGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'tutors' => Tutor::query()
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get()
                ->map(static fn (Tutor $t): array => [
                    'id' => $t->id,
                    'display_name' => $t->displayName(),
                ])->all(),
            'filters' => [
                'semester_id' => $activeSemesterId ?? '',
                'study_group_id' => $studyGroupId ?: '',
                'tutor_id' => $tutorId ?: '',
                'modus' => $learningMode,
                'hari' => $dayOfWeek ?: '',
            ],
            'canManage' => $request->user()->can('schedules.manage'),
        ]);
    }

    public function store(Request $request, UpsertClassScheduleAction $action): RedirectResponse
    {
        Gate::authorize('create', ClassSchedule::class);

        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'starts_time' => ['required', 'date_format:H:i'],
            'ends_time' => ['required', 'date_format:H:i'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'meeting_url_or_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $action->execute($validated);

        return back()->with('success', 'Jadwal belajar berhasil ditambahkan tanpa bentrok.');
    }

    public function update(
        Request $request,
        ClassSchedule $schedule,
        UpsertClassScheduleAction $action,
    ): RedirectResponse {
        Gate::authorize('update', $schedule);

        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'facility_id' => ['nullable', 'integer', 'exists:facilities,id'],
            'day_of_week' => ['required', 'integer', 'min:1', 'max:7'],
            'starts_time' => ['required', 'date_format:H:i'],
            'ends_time' => ['required', 'date_format:H:i'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri'],
            'meeting_url_or_location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $action->execute($validated, $schedule);

        return back()->with('success', 'Jadwal belajar berhasil diperbarui.');
    }

    public function destroy(ClassSchedule $schedule): RedirectResponse
    {
        Gate::authorize('delete', $schedule);

        $schedule->delete();

        return back()->with('success', 'Jadwal belajar berhasil dihapus.');
    }
}

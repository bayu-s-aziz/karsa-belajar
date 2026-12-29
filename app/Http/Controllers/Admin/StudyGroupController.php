<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\StudyGroup;
use App\Models\Tutor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudyGroupController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StudyGroup::class);

        $search = trim((string) $request->string('cari', ''));
        $programId = $request->integer('program_id');
        $academicYearId = $request->integer('academic_year_id');

        $studyGroups = StudyGroup::query()
            ->with([
                'academicYear:id,name',
                'educationProgram:id,name,code',
                'programLevel:id,name,phase_code',
                'homeroomTutor:id,full_name,front_title,back_title',
            ])
            ->withCount(['activeStudents', 'teachingAssignments'])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($programId > 0, fn ($q) => $q->where('education_program_id', $programId))
            ->when($academicYearId > 0, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->orderByDesc('is_active')
            ->orderBy('education_program_id')
            ->orderBy('name')
            ->get()
            ->map(static fn (StudyGroup $group): array => [
                'id' => $group->id,
                'academic_year_id' => $group->academic_year_id,
                'academic_year_name' => $group->academicYear?->name ?? '-',
                'education_program_id' => $group->education_program_id,
                'program_name' => $group->educationProgram?->name ?? '-',
                'program_level_id' => $group->program_level_id,
                'level_name' => $group->programLevel?->name ?? '-',
                'homeroom_tutor_id' => $group->homeroom_tutor_id,
                'homeroom_tutor_name' => $group->homeroomTutor?->displayName(),
                'code' => $group->code,
                'name' => $group->name,
                'default_learning_mode' => $group->default_learning_mode,
                'capacity' => $group->capacity,
                'active_students_count' => (int) $group->active_students_count,
                'teaching_assignments_count' => (int) $group->teaching_assignments_count,
                'is_active' => $group->is_active,
            ]);

        return Inertia::render('admin/StudyGroups/Index', [
            'studyGroups' => $studyGroups,
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('starts_on')->get(['id', 'name']),
            'programs' => EducationProgram::query()
                ->where('is_active', true)
                ->with(['levels' => fn ($q) => $q->orderBy('id')->select(['id', 'education_program_id', 'name'])])
                ->orderBy('sort_order')
                ->get(['id', 'name', 'code']),
            'tutors' => Tutor::query()
                ->where('is_active', true)
                ->orderBy('full_name')
                ->get()
                ->map(static fn (Tutor $t): array => [
                    'id' => $t->id,
                    'display_name' => $t->displayName(),
                    'specialization' => $t->specialization,
                ])->all(),
            'filters' => [
                'cari' => $search,
                'program_id' => $programId ?: '',
                'academic_year_id' => $academicYearId ?: '',
            ],
            'canManage' => $request->user()->can('study_groups.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', StudyGroup::class);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'homeroom_tutor_id' => ['nullable', 'integer', 'exists:tutors,id'],
            'code' => ['required', 'string', 'max:30', 'unique:study_groups,code'],
            'name' => ['required', 'string', 'max:120'],
            'default_learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,campuran'],
            'capacity' => ['required', 'integer', 'min:5', 'max:120'],
            'is_active' => ['required', 'boolean'],
        ]);

        StudyGroup::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return back()->with('success', "Rombongan belajar {$validated['name']} berhasil dibuat.");
    }

    public function update(Request $request, StudyGroup $studyGroup): RedirectResponse
    {
        Gate::authorize('update', $studyGroup);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'homeroom_tutor_id' => ['nullable', 'integer', 'exists:tutors,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('study_groups', 'code')->ignore($studyGroup->id)],
            'name' => ['required', 'string', 'max:120'],
            'default_learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,campuran'],
            'capacity' => ['required', 'integer', 'min:5', 'max:120'],
            'is_active' => ['required', 'boolean'],
        ]);

        $studyGroup->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return back()->with('success', "Rombongan belajar {$studyGroup->name} berhasil diperbarui.");
    }

    public function destroy(StudyGroup $studyGroup): RedirectResponse
    {
        Gate::authorize('delete', $studyGroup);

        if ($studyGroup->activeStudents()->exists()) {
            return back()->with('error', 'Rombel tidak dapat dihapus karena masih memiliki Warga Belajar aktif. Pindahkan Warga Belajar terlebih dahulu.');
        }

        $studyGroup->delete();

        return back()->with('success', 'Rombongan belajar berhasil dihapus.');
    }
}

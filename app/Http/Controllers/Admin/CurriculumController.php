<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CurriculumSkkAllocation;
use App\Models\EducationProgram;
use App\Models\ProgramLevel;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CurriculumController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()->can('curriculum.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat kurikulum dan SKK.');
        }

        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->with(['levels' => fn ($q) => $q->orderBy('id')])
            ->orderBy('sort_order')
            ->get();

        $programId = $request->integer('program_id');
        $selectedProgram = $programId > 0
            ? $programs->firstWhere('id', $programId)
            : $programs->first();

        $levelId = $request->integer('program_level_id');
        $selectedLevel = $selectedProgram
            ? ($levelId > 0
                ? $selectedProgram->levels->firstWhere('id', $levelId)
                : $selectedProgram->levels->first())
            : null;

        $subjects = $selectedProgram
            ? Subject::query()
                ->where('education_program_id', $selectedProgram->id)
                ->withCount(['teachingAssignments', 'skkAllocations'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(static fn (Subject $sub): array => [
                    'id' => $sub->id,
                    'education_program_id' => $sub->education_program_id,
                    'code' => $sub->code,
                    'name' => $sub->name,
                    'group_category' => $sub->group_category,
                    'default_skk_weight' => $sub->default_skk_weight,
                    'sort_order' => $sub->sort_order,
                    'is_active' => $sub->is_active,
                    'teaching_assignments_count' => (int) $sub->teaching_assignments_count,
                    'skk_allocations_count' => (int) $sub->skk_allocations_count,
                ])->all()
            : [];

        $allocations = $selectedLevel
            ? CurriculumSkkAllocation::query()
                ->where('program_level_id', $selectedLevel->id)
                ->with('subject:id,code,name,group_category,default_skk_weight,is_active')
                ->get()
                ->sortBy(static fn (CurriculumSkkAllocation $a): string => sprintf('%03d-%s', $a->subject?->id ?? 0, $a->subject?->name ?? ''))
                ->values()
                ->map(static fn (CurriculumSkkAllocation $a): array => [
                    'id' => $a->id,
                    'program_level_id' => $a->program_level_id,
                    'subject_id' => $a->subject_id,
                    'subject_code' => $a->subject?->code ?? '-',
                    'subject_name' => $a->subject?->name ?? '-',
                    'subject_category' => $a->subject?->group_category ?? 'umum',
                    'skk_target' => $a->skk_target,
                    'recommended_face_to_face_hours' => (float) $a->recommended_face_to_face_hours,
                    'recommended_tutorial_hours' => (float) $a->recommended_tutorial_hours,
                    'recommended_independent_hours' => (float) $a->recommended_independent_hours,
                    'learning_outcomes_summary' => $a->learning_outcomes_summary ?? '',
                    'is_mandatory' => $a->is_mandatory,
                ])->all()
            : [];

        $categoryBreakdown = [
            'umum' => 0,
            'pemberdayaan' => 0,
            'keterampilan' => 0,
            'keaksaraan' => 0,
        ];
        foreach ($allocations as $row) {
            $cat = $row['subject_category'];
            if (array_key_exists($cat, $categoryBreakdown)) {
                $categoryBreakdown[$cat] += $row['skk_target'];
            }
        }

        $totalMappedSkk = array_sum($categoryBreakdown);

        return Inertia::render('admin/Academic/Curriculum', [
            'programs' => $programs->map(static fn (EducationProgram $p): array => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'equivalency_label' => $p->equivalency_label,
                'total_skk_target' => $p->total_skk_target,
                'levels' => $p->levels->map(static fn (ProgramLevel $l): array => [
                    'id' => $l->id,
                    'code' => $l->code,
                    'name' => $l->name,
                    'phase_code' => $l->phase_code,
                    'min_skk_required' => $l->min_skk_required,
                ])->all(),
            ])->all(),
            'selectedProgramId' => $selectedProgram?->id,
            'selectedLevel' => $selectedLevel ? [
                'id' => $selectedLevel->id,
                'code' => $selectedLevel->code,
                'name' => $selectedLevel->name,
                'phase_code' => $selectedLevel->phase_code,
                'min_skk_required' => $selectedLevel->min_skk_required,
            ] : null,
            'subjects' => $subjects,
            'allocations' => $allocations,
            'skkSummary' => [
                'mapped_total' => $totalMappedSkk,
                'required_total' => $selectedLevel?->min_skk_required ?? 0,
                'breakdown' => $categoryBreakdown,
            ],
            'canManage' => $request->user()->can('curriculum.manage'),
        ]);
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        if (! $request->user()->can('curriculum.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'code' => ['required', 'string', 'max:30', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:150'],
            'group_category' => ['required', 'string', 'in:umum,pemberdayaan,keterampilan,keaksaraan'],
            'default_skk_weight' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        Subject::query()->create([
            'education_program_id' => $validated['education_program_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'group_category' => $validated['group_category'],
            'default_skk_weight' => $validated['default_skk_weight'],
            'sort_order' => (int) Subject::query()->where('education_program_id', $validated['education_program_id'])->max('sort_order') + 1,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return back()->with('success', "Mata pelajaran {$validated['name']} berhasil ditambahkan.");
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        if (! $request->user()->can('curriculum.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['required', 'string', 'max:150'],
            'group_category' => ['required', 'string', 'in:umum,pemberdayaan,keterampilan,keaksaraan'],
            'default_skk_weight' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['required', 'boolean'],
        ]);

        $subject->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Mata pelajaran {$subject->name} berhasil diperbarui.");
    }

    public function destroySubject(Request $request, Subject $subject): RedirectResponse
    {
        if (! $request->user()->can('curriculum.manage')) {
            abort(403);
        }

        if ($subject->teachingAssignments()->exists()) {
            return back()->with('error', 'Mata pelajaran tidak dapat dihapus karena masih digunakan pada penugasan mengajar tutor.');
        }

        $subject->delete();

        return back()->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function upsertAllocation(Request $request): RedirectResponse
    {
        if (! $request->user()->can('curriculum.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'program_level_id' => ['required', 'integer', 'exists:program_levels,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'skk_target' => ['required', 'integer', 'min:1', 'max:30'],
            'recommended_face_to_face_hours' => ['required', 'numeric', 'min:0', 'max:20'],
            'recommended_tutorial_hours' => ['required', 'numeric', 'min:0', 'max:20'],
            'recommended_independent_hours' => ['required', 'numeric', 'min:0', 'max:20'],
            'learning_outcomes_summary' => ['nullable', 'string', 'max:2000'],
            'is_mandatory' => ['required', 'boolean'],
        ]);

        $level = ProgramLevel::query()->findOrFail($validated['program_level_id']);
        $subject = Subject::query()->findOrFail($validated['subject_id']);

        if ($level->education_program_id !== $subject->education_program_id) {
            return back()->withErrors([
                'subject_id' => 'Mata pelajaran harus berasal dari program pendidikan yang sama dengan Tingkatan/Fase terpilih.',
            ]);
        }

        CurriculumSkkAllocation::query()->updateOrCreate(
            [
                'program_level_id' => $level->id,
                'subject_id' => $subject->id,
            ],
            [
                'skk_target' => $validated['skk_target'],
                'recommended_face_to_face_hours' => $validated['recommended_face_to_face_hours'],
                'recommended_tutorial_hours' => $validated['recommended_tutorial_hours'],
                'recommended_independent_hours' => $validated['recommended_independent_hours'],
                'learning_outcomes_summary' => $validated['learning_outcomes_summary'] ?? null,
                'is_mandatory' => $validated['is_mandatory'],
            ],
        );

        return back()->with('success', "Pemetaan SKK {$subject->name} pada {$level->name} berhasil disimpan.");
    }

    public function destroyAllocation(Request $request, CurriculumSkkAllocation $allocation): RedirectResponse
    {
        if (! $request->user()->can('curriculum.manage')) {
            abort(403);
        }

        $allocation->delete();

        return back()->with('success', 'Pemetaan SKK berhasil dihapus dari fase ini.');
    }
}

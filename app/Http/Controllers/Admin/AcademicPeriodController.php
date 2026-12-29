<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Academic\ActivateAcademicPeriodAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\ProgramLevel;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()->can('academic_periods.manage') && ! $request->user()->can('curriculum.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka periode akademik.');
        }

        $academicYears = AcademicYear::query()
            ->with(['semesters' => fn ($q) => $q->orderBy('term_number')])
            ->withCount('studyGroups')
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get()
            ->map(static fn (AcademicYear $year): array => [
                'id' => $year->id,
                'code' => $year->code,
                'name' => $year->name,
                'starts_on' => $year->starts_on->toDateString(),
                'ends_on' => $year->ends_on->toDateString(),
                'is_active' => $year->is_active,
                'study_groups_count' => (int) $year->study_groups_count,
                'semesters' => $year->semesters->map(static fn (Semester $sem): array => [
                    'id' => $sem->id,
                    'academic_year_id' => $sem->academic_year_id,
                    'term_number' => $sem->term_number,
                    'name' => $sem->name,
                    'starts_on' => $sem->starts_on->toDateString(),
                    'ends_on' => $sem->ends_on->toDateString(),
                    'report_date' => $sem->report_date?->toDateString() ?? '',
                    'is_active' => $sem->is_active,
                ])->all(),
            ]);

        $programs = EducationProgram::query()
            ->with([
                'levels' => fn ($q) => $q
                    ->withCount(['students', 'studyGroups', 'skkAllocations'])
                    ->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'id' => $program->id,
                'code' => $program->code,
                'name' => $program->name,
                'equivalency_label' => $program->equivalency_label,
                'total_skk_target' => $program->total_skk_target,
                'levels' => $program->levels->map(static fn (ProgramLevel $level): array => [
                    'id' => $level->id,
                    'education_program_id' => $level->education_program_id,
                    'code' => $level->code,
                    'name' => $level->name,
                    'phase_code' => $level->phase_code,
                    'grade_equivalent' => $level->grade_equivalent,
                    'min_skk_required' => $level->min_skk_required,
                    'students_count' => (int) $level->students_count,
                    'study_groups_count' => (int) $level->study_groups_count,
                    'skk_allocations_count' => (int) $level->skk_allocations_count,
                ])->all(),
            ]);

        return Inertia::render('admin/Academic/Periods', [
            'academicYears' => $academicYears,
            'programs' => $programs,
            'canManage' => $request->user()->can('academic_periods.manage'),
        ]);
    }

    public function storeYear(Request $request, ActivateAcademicPeriodAction $activator): RedirectResponse
    {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:academic_years,code'],
            'name' => ['required', 'string', 'max:60'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $year = AcademicYear::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
            'is_active' => false,
        ]);

        if (! empty($validated['is_active'])) {
            $activator->activateYear($year);
        }

        return back()->with('success', "Tahun Ajaran {$year->name} berhasil ditambahkan.");
    }

    public function updateYear(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('academic_years', 'code')->ignore($academicYear->id)],
            'name' => ['required', 'string', 'max:60'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ]);

        $academicYear->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
        ]);

        return back()->with('success', "Tahun Ajaran {$academicYear->name} berhasil diperbarui.");
    }

    public function activateYear(
        Request $request,
        AcademicYear $academicYear,
        ActivateAcademicPeriodAction $activator,
    ): RedirectResponse {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $activator->activateYear($academicYear);

        return back()->with('success', "{$academicYear->name} ditetapkan sebagai Tahun Ajaran aktif.");
    }

    public function storeSemester(Request $request, ActivateAcademicPeriodAction $activator): RedirectResponse
    {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'term_number' => [
                'required',
                'integer',
                'in:1,2',
                Rule::unique('semesters', 'term_number')->where('academic_year_id', $request->integer('academic_year_id')),
            ],
            'name' => ['required', 'string', 'max:60'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'report_date' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'term_number.unique' => 'Semester dengan nomor urut tersebut sudah terdaftar pada Tahun Ajaran ini.',
        ]);

        $semester = Semester::query()->create([
            'academic_year_id' => $validated['academic_year_id'],
            'term_number' => $validated['term_number'],
            'name' => trim($validated['name']),
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
            'report_date' => $validated['report_date'] ?? null,
            'is_active' => false,
        ]);

        if (! empty($validated['is_active'])) {
            $activator->activateSemester($semester);
        }

        return back()->with('success', "{$semester->name} berhasil ditambahkan.");
    }

    public function updateSemester(Request $request, Semester $semester): RedirectResponse
    {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'report_date' => ['nullable', 'date'],
        ]);

        $semester->update([
            'name' => trim($validated['name']),
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
            'report_date' => $validated['report_date'] ?? null,
        ]);

        return back()->with('success', "{$semester->name} berhasil diperbarui.");
    }

    public function activateSemester(
        Request $request,
        Semester $semester,
        ActivateAcademicPeriodAction $activator,
    ): RedirectResponse {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $activator->activateSemester($semester);

        return back()->with('success', "{$semester->name} ({$semester->academicYear?->name}) ditetapkan sebagai semester aktif.");
    }

    public function storeLevel(Request $request): RedirectResponse
    {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'education_program_id' => ['required', 'integer', 'exists:education_programs,id'],
            'code' => ['required', 'string', 'max:30', 'unique:program_levels,code'],
            'name' => ['required', 'string', 'max:120'],
            'phase_code' => ['required', 'string', 'max:15'],
            'grade_equivalent' => ['nullable', 'integer', 'min:1', 'max:12'],
            'min_skk_required' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        ProgramLevel::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'phase_code' => strtoupper(trim($validated['phase_code'])),
        ]);

        return back()->with('success', "Tingkatan / Fase {$validated['name']} berhasil ditambahkan.");
    }

    public function updateLevel(Request $request, ProgramLevel $programLevel): RedirectResponse
    {
        if (! $request->user()->can('academic_periods.manage')) {
            abort(403);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('program_levels', 'code')->ignore($programLevel->id)],
            'name' => ['required', 'string', 'max:120'],
            'phase_code' => ['required', 'string', 'max:15'],
            'grade_equivalent' => ['nullable', 'integer', 'min:1', 'max:12'],
            'min_skk_required' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        $programLevel->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'phase_code' => strtoupper(trim($validated['phase_code'])),
        ]);

        return back()->with('success', "Tingkatan / Fase {$programLevel->name} berhasil diperbarui.");
    }
}

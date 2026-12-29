<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Assessments\GenerateAndPublishSemesterReportAction;
use App\Actions\Assessments\SaveSubjectAssessmentsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tutor\SaveSubjectAssessmentsRequest;
use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\StudyGroup;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use App\Services\EraporPdfService;
use App\Services\GradebookQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class EraporController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SemesterReport::class);

        $semesters = Semester::query()
            ->with('academicYear:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get();

        $semesterId = $request->integer('semester_id');
        $selectedSemester = $semesterId > 0
            ? $semesters->firstWhere('id', $semesterId)
            : ($semesters->firstWhere('is_active', true) ?? $semesters->first());
        $activeSemesterId = $selectedSemester?->id;

        $studyGroupId = $request->integer('study_group_id');
        $statusFilter = trim((string) $request->string('status', ''));

        $studyGroups = StudyGroup::query()
            ->where('is_active', true)
            ->with([
                'educationProgram:id,name',
                'programLevel:id,name,phase_code',
                'homeroomTutor:id,full_name,front_title,back_title',
            ])
            ->withCount('activeStudents')
            ->orderBy('education_program_id')
            ->orderBy('name')
            ->get();

        $groupIds = $studyGroups->pluck('id')->all();

        $assignmentsByGroup = $activeSemesterId && $groupIds !== []
            ? TeachingAssignment::query()
                ->where('semester_id', $activeSemesterId)
                ->whereIn('study_group_id', $groupIds)
                ->where('is_active', true)
                ->with(['subject:id,code,name,group_category', 'tutor:id,full_name,front_title,back_title'])
                ->get()
                ->groupBy('study_group_id')
            : collect();

        $allAssignmentIds = $assignmentsByGroup->flatten()->pluck('id')->all();

        $assessmentStatsByAssignment = $allAssignmentIds !== []
            ? SubjectAssessment::query()
                ->whereIn('teaching_assignment_id', $allAssignmentIds)
                ->selectRaw('teaching_assignment_id, COUNT(*) as graded_count, AVG(final_score) as avg_score')
                ->groupBy('teaching_assignment_id')
                ->get()
                ->keyBy('teaching_assignment_id')
            : collect();

        $reportCountsByGroup = $activeSemesterId && $groupIds !== []
            ? SemesterReport::query()
                ->where('semester_id', $activeSemesterId)
                ->whereIn('study_group_id', $groupIds)
                ->selectRaw("study_group_id, COUNT(*) as total_reports, SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count, SUM(CASE WHEN status = 'terbit' THEN 1 ELSE 0 END) as published_count")
                ->groupBy('study_group_id')
                ->get()
                ->keyBy('study_group_id')
            : collect();

        $studyGroupReadiness = $studyGroups->map(static function (StudyGroup $group) use ($assignmentsByGroup, $assessmentStatsByAssignment, $reportCountsByGroup): array {
            $groupAssignments = $assignmentsByGroup->get($group->id, collect());
            $gradedCells = (int) $groupAssignments->sum(static fn (TeachingAssignment $a): int => (int) ($assessmentStatsByAssignment->get($a->id)?->graded_count ?? 0));
            $expectedCells = $groupAssignments->count() * (int) $group->active_students_count;
            $reportStat = $reportCountsByGroup->get($group->id);

            return [
                'id' => $group->id,
                'code' => $group->code,
                'name' => $group->name,
                'program_name' => $group->educationProgram?->name ?? '-',
                'level_name' => $group->programLevel?->name ?? '-',
                'homeroom_tutor_name' => $group->homeroomTutor?->displayName() ?? '-',
                'active_students_count' => (int) $group->active_students_count,
                'assignments_count' => $groupAssignments->count(),
                'graded_cells' => $gradedCells,
                'expected_cells' => $expectedCells,
                'completion_rate' => $expectedCells > 0 ? min(100, (int) round(($gradedCells / $expectedCells) * 100)) : 0,
                'draft_reports_count' => $reportStat ? (int) $reportStat->draft_count : 0,
                'published_reports_count' => $reportStat ? (int) $reportStat->published_count : 0,
                'total_reports_count' => $reportStat ? (int) $reportStat->total_reports : 0,
            ];
        })->all();

        $inspectedGroupId = $studyGroupId > 0 ? $studyGroupId : ($studyGroups->first()?->id ?? 0);
        $inspectedGroup = $studyGroups->firstWhere('id', $inspectedGroupId);
        $classAssignments = $inspectedGroupId > 0
            ? $assignmentsByGroup->get($inspectedGroupId, collect())->map(static function (TeachingAssignment $a) use ($assessmentStatsByAssignment, $inspectedGroup): array {
                $stat = $assessmentStatsByAssignment->get($a->id);

                return [
                    'id' => $a->id,
                    'subject_code' => $a->subject?->code ?? '-',
                    'subject_name' => $a->subject?->name ?? '-',
                    'subject_category' => $a->subject?->group_category ?? 'umum',
                    'tutor_name' => $a->tutor?->displayName() ?? '-',
                    'skk_weight' => $a->skk_weight,
                    'graded_count' => $stat ? (int) $stat->graded_count : 0,
                    'students_count' => (int) ($inspectedGroup?->active_students_count ?? 0),
                    'average_score' => $stat && $stat->avg_score !== null ? round((float) $stat->avg_score, 2) : null,
                    'gradebook_url' => route('admin.erapor.gradebook', $a),
                ];
            })->values()->all()
            : [];

        $reportsQuery = SemesterReport::query()
            ->with([
                'student:id,nis_local,nisn,full_name,education_program_id',
                'student.educationProgram:id,name',
                'studyGroup:id,name,code',
                'programLevel:id,name,phase_code',
                'verification:id,verification_code,status',
                'publisher:id,name',
            ])
            ->when($activeSemesterId, fn ($q) => $q->where('semester_id', $activeSemesterId))
            ->when($studyGroupId > 0, fn ($q) => $q->where('study_group_id', $studyGroupId))
            ->when(in_array($statusFilter, ['draft', 'terbit', 'dicabut'], true), fn ($q) => $q->where('status', $statusFilter));

        $summaryStats = [
            'total_reports' => (clone $reportsQuery)->count(),
            'draft_count' => (clone $reportsQuery)->where('status', 'draft')->count(),
            'published_count' => (clone $reportsQuery)->where('status', 'terbit')->count(),
            'revoked_count' => (clone $reportsQuery)->where('status', 'dicabut')->count(),
        ];

        $reports = $reportsQuery
            ->orderByDesc('published_at')
            ->orderBy('report_number')
            ->paginate(20)
            ->withQueryString()
            ->through(static fn (SemesterReport $r): array => [
                'id' => $r->id,
                'report_number' => $r->report_number,
                'student_id' => $r->student_id,
                'nis_local' => $r->student?->nis_local ?? '-',
                'student_name' => $r->student?->full_name ?? '-',
                'program_name' => $r->student?->educationProgram?->name ?? '-',
                'study_group_name' => $r->studyGroup?->name ?? '-',
                'level_name' => $r->programLevel?->name ?? '-',
                'average_score' => (float) $r->average_score,
                'total_skk_earned' => $r->total_skk_earned,
                'total_skk_load' => $r->total_skk_load,
                'cumulative_skk_earned' => $r->cumulative_skk_earned,
                'promotion_decision' => $r->promotion_decision,
                'status' => $r->status,
                'issued_date' => $r->issued_date?->toDateString(),
                'published_at' => $r->published_at?->toIso8601String(),
                'publisher_name' => $r->publisher?->name,
                'verification_code' => $r->verification?->verification_code,
                'verification_url' => $r->verification
                    ? route('public.verification.show', ['code' => $r->verification->verification_code])
                    : null,
                'show_url' => route('admin.erapor.show', $r),
                'pdf_url' => route('admin.erapor.pdf', $r),
            ]);

        return Inertia::render('admin/Assessments/EraporIndex', [
            'summary' => $summaryStats,
            'semesters' => $semesters->map(static fn (Semester $s): array => [
                'id' => $s->id,
                'label' => ($s->academicYear?->name ?? '').' — '.$s->name,
                'is_active' => $s->is_active,
            ])->all(),
            'studyGroupReadiness' => $studyGroupReadiness,
            'inspectedGroupName' => $inspectedGroup?->name,
            'classAssignments' => $classAssignments,
            'reports' => $reports,
            'canPublish' => $request->user()->can('erapor.publish'),
            'canManageAssessments' => $request->user()->can('assessments.manage'),
            'filters' => [
                'semester_id' => $activeSemesterId ?? '',
                'study_group_id' => $studyGroupId ?: '',
                'status' => $statusFilter,
            ],
        ]);
    }

    public function gradebook(
        TeachingAssignment $teachingAssignment,
        GradebookQueryService $gradebookQuery,
    ): Response {
        Gate::authorize('manageForAssignment', [SubjectAssessment::class, $teachingAssignment]);

        return Inertia::render(
            'tutor/Assessments/Gradebook',
            $gradebookQuery->buildPayload(
                teachingAssignment: $teachingAssignment,
                portal: 'admin',
                backUrl: route('admin.erapor.index', [
                    'semester_id' => $teachingAssignment->semester_id,
                    'study_group_id' => $teachingAssignment->study_group_id,
                ]),
                saveUrl: route('admin.erapor.gradebook.save', $teachingAssignment),
            ),
        );
    }

    public function saveGradebook(
        SaveSubjectAssessmentsRequest $request,
        TeachingAssignment $teachingAssignment,
        SaveSubjectAssessmentsAction $action,
    ): RedirectResponse {
        Gate::authorize('manageForAssignment', [SubjectAssessment::class, $teachingAssignment]);

        $validated = $request->validated();

        $savedCount = $action->execute(
            assignment: $teachingAssignment,
            actor: $request->user(),
            rows: $validated['rows'],
            kktp: (float) $validated['kktp'],
            regenerateDescriptions: (bool) ($validated['regenerate_descriptions'] ?? false),
            lockScores: (bool) ($validated['lock_scores'] ?? false),
        );

        return back()->with('success', "{$savedCount} nilai Warga Belajar berhasil diperbarui dan ketuntasan SKK dihitung ulang.");
    }

    public function compile(Request $request, GenerateAndPublishSemesterReportAction $action): RedirectResponse
    {
        Gate::authorize('publish', SemesterReport::class);

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'study_group_id' => ['required', 'integer', 'exists:study_groups,id'],
        ], [
            'semester_id.required' => 'Semester wajib dipilih.',
            'study_group_id.required' => 'Rombongan belajar wajib dipilih untuk kompilasi rapor.',
        ]);

        $semester = Semester::query()->findOrFail((int) $validated['semester_id']);
        $studyGroup = StudyGroup::query()->findOrFail((int) $validated['study_group_id']);

        $compiled = $action->compileStudyGroupDrafts($semester, $studyGroup);

        return back()->with('success', "{$compiled} draft e-Rapor Rombel {$studyGroup->name} berhasil dikompilasi dari nilai SKK & presensi terbaru.");
    }

    public function show(Request $request, SemesterReport $report): Response
    {
        Gate::authorize('viewAny', SemesterReport::class);

        $report->load([
            'student:id,nis_local,nisn,full_name,gender,education_program_id',
            'student.educationProgram:id,name,equivalency_label,total_skk_target',
            'academicYear:id,name',
            'semester:id,name,term_number,report_date',
            'studyGroup.homeroomTutor:id,full_name,front_title,back_title',
            'programLevel:id,name,phase_code,min_skk_required',
            'publisher:id,name',
            'verification:id,verification_code,status,revoked_reason,scan_count,issued_at',
        ]);

        $assignmentIds = TeachingAssignment::query()
            ->where('semester_id', $report->semester_id)
            ->where('study_group_id', $report->study_group_id)
            ->pluck('id')
            ->all();

        $assessments = $assignmentIds !== []
            ? SubjectAssessment::query()
                ->where('student_id', $report->student_id)
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->with(['teachingAssignment.subject:id,code,name,group_category,sort_order', 'teachingAssignment.tutor:id,full_name,front_title,back_title'])
                ->get()
                ->sortBy(static fn (SubjectAssessment $a): string => sprintf(
                    '%03d-%s',
                    $a->teachingAssignment?->subject?->sort_order ?? 999,
                    $a->teachingAssignment?->subject?->name ?? '',
                ))
                ->values()
                ->map(static fn (SubjectAssessment $a): array => [
                    'id' => $a->id,
                    'subject_code' => $a->teachingAssignment?->subject?->code ?? '-',
                    'subject_name' => $a->teachingAssignment?->subject?->name ?? '-',
                    'subject_category' => $a->teachingAssignment?->subject?->group_category ?? 'umum',
                    'tutor_name' => $a->teachingAssignment?->tutor?->displayName() ?? '-',
                    'skk_weight' => $a->teachingAssignment?->skk_weight ?? 0,
                    'formative_score' => $a->formative_score !== null ? (float) $a->formative_score : null,
                    'summative_score' => $a->summative_score !== null ? (float) $a->summative_score : null,
                    'practical_score' => $a->practical_score !== null ? (float) $a->practical_score : null,
                    'final_score' => (float) $a->final_score,
                    'predicate' => $a->predicate,
                    'kktp' => (float) $a->minimum_mastery_target,
                    'is_skk_achieved' => $a->is_skk_achieved,
                    'skk_earned' => $a->skk_earned,
                    'competency_description' => $a->competency_description ?? '',
                ])->all()
            : [];

        return Inertia::render('admin/Assessments/EraporShow', [
            'report' => [
                'id' => $report->id,
                'report_number' => $report->report_number,
                'status' => $report->status,
                'student_name' => $report->student?->full_name ?? '-',
                'nis_local' => $report->student?->nis_local ?? '-',
                'nisn' => $report->student?->nisn,
                'program_name' => $report->student?->educationProgram?->name ?? '-',
                'equivalency_label' => $report->student?->educationProgram?->equivalency_label ?? '-',
                'program_skk_target' => $report->student?->educationProgram?->total_skk_target ?? 0,
                'academic_year_name' => $report->academicYear?->name ?? '-',
                'semester_name' => $report->semester?->name ?? '-',
                'study_group_name' => $report->studyGroup?->name ?? '-',
                'homeroom_tutor_name' => $report->studyGroup?->homeroomTutor?->displayName() ?? '-',
                'level_name' => $report->programLevel?->name ?? '-',
                'phase_code' => $report->programLevel?->phase_code ?? '-',
                'average_score' => (float) $report->average_score,
                'total_skk_load' => $report->total_skk_load,
                'total_skk_earned' => $report->total_skk_earned,
                'cumulative_skk_earned' => $report->cumulative_skk_earned,
                'present_days' => $report->present_days,
                'excused_days' => $report->excused_days,
                'sick_days' => $report->sick_days,
                'absent_days' => $report->absent_days,
                'homeroom_notes' => $report->homeroom_notes ?? '',
                'promotion_decision' => $report->promotion_decision ?? 'lanjut_semester',
                'issued_date' => $report->issued_date?->toDateString() ?? now()->toDateString(),
                'published_at' => $report->published_at?->toIso8601String(),
                'publisher_name' => $report->publisher?->name,
                'verification' => $report->verification ? [
                    'verification_code' => $report->verification->verification_code,
                    'status' => $report->verification->status,
                    'revoked_reason' => $report->verification->revoked_reason,
                    'scan_count' => $report->verification->scan_count,
                    'url' => route('public.verification.show', ['code' => $report->verification->verification_code]),
                ] : null,
                'pdf_url' => route('admin.erapor.pdf', $report),
            ],
            'assessments' => $assessments,
            'canPublish' => $request->user()->can('erapor.publish'),
        ]);
    }

    public function publish(
        Request $request,
        SemesterReport $report,
        GenerateAndPublishSemesterReportAction $action,
    ): RedirectResponse {
        Gate::authorize('publish', SemesterReport::class);

        $validated = $request->validate([
            'homeroom_notes' => ['nullable', 'string', 'max:1000'],
            'promotion_decision' => ['nullable', 'string', 'in:lanjut_semester,naik_fase,lulus,belum_tuntas'],
            'issued_date' => ['nullable', 'date'],
        ]);

        $published = $action->publish($report, $request->user(), $validated);

        return back()->with('success', "e-Rapor {$published->report_number} resmi diterbitkan dengan kode verifikasi QR {$published->verification?->verification_code}.");
    }

    public function publishBulk(Request $request, GenerateAndPublishSemesterReportAction $action): RedirectResponse
    {
        Gate::authorize('publish', SemesterReport::class);

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'study_group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'issued_date' => ['nullable', 'date'],
        ]);

        $semester = Semester::query()->findOrFail((int) $validated['semester_id']);
        $studyGroup = StudyGroup::query()->findOrFail((int) $validated['study_group_id']);

        $action->compileStudyGroupDrafts($semester, $studyGroup);

        $drafts = SemesterReport::query()
            ->where('semester_id', $semester->id)
            ->where('study_group_id', $studyGroup->id)
            ->where('status', 'draft')
            ->get();

        $publishedCount = 0;
        $meta = isset($validated['issued_date']) && $validated['issued_date']
            ? ['issued_date' => $validated['issued_date']]
            : [];

        foreach ($drafts as $draft) {
            $action->publish($draft, $request->user(), $meta);
            $publishedCount++;
        }

        if ($publishedCount === 0) {
            return back()->with('warning', "Seluruh e-Rapor aktif Rombel {$studyGroup->name} pada semester ini sudah diterbitkan.");
        }

        return back()->with('success', "{$publishedCount} e-Rapor Rombel {$studyGroup->name} resmi diterbitkan lengkap dengan QR verifikasi publik.");
    }

    public function revoke(
        Request $request,
        SemesterReport $report,
        GenerateAndPublishSemesterReportAction $action,
    ): RedirectResponse {
        Gate::authorize('revoke', $report);

        $validated = $request->validate([
            'revoked_reason' => ['required', 'string', 'min:5', 'max:400'],
        ], [
            'revoked_reason.required' => 'Alasan pencabutan e-Rapor wajib diisi.',
            'revoked_reason.min' => 'Alasan pencabutan minimal 5 karakter.',
        ]);

        $action->revoke($report, $validated['revoked_reason']);

        return back()->with('success', "e-Rapor {$report->report_number} telah dicabut dan status QR verifikasi publik diperbarui.");
    }

    public function pdf(SemesterReport $report, EraporPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $report);

        return $pdfService->render($report);
    }
}

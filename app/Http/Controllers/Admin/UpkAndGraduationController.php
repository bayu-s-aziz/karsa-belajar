<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Assessments\ExecuteMassGraduationAction;
use App\Actions\Assessments\ExecuteMassPromotionAction;
use App\Actions\Assessments\SaveUpkExamScoresAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExecuteMassGraduationRequest;
use App\Http\Requests\Admin\ExecuteMassPromotionRequest;
use App\Http\Requests\Admin\SaveUpkExamScoresRequest;
use App\Http\Requests\Admin\UpdateDiplomaSerialRequest;
use App\Models\AcademicYear;
use App\Models\GraduationRecord;
use App\Models\ProgramLevel;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\SubjectAssessment;
use App\Models\UpkExamRecord;
use App\Services\SklTranscriptPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UpkAndGraduationController extends Controller
{
    public function index(Request $request): Response
    {
        $canManageUpk = $request->user()->can('upk.manage');
        $canManageGraduation = $request->user()->can('graduation.manage');

        if (! $canManageUpk && ! $canManageGraduation) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola UPK, kenaikan fase, atau kelulusan.');
        }

        $requestedTab = (string) $request->string('tab', '');
        $activeTab = in_array($requestedTab, ['upk', 'kenaikan', 'kelulusan'], true)
            ? $requestedTab
            : ($canManageUpk ? 'upk' : 'kelulusan');

        $academicYears = AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('starts_on')
            ->get(['id', 'name', 'is_active']);

        $yearId = $request->integer('academic_year_id');
        $selectedYear = $yearId > 0
            ? $academicYears->firstWhere('id', $yearId)
            : ($academicYears->firstWhere('is_active', true) ?? $academicYears->first());
        $activeYearId = $selectedYear?->id;

        $studyGroups = StudyGroup::query()
            ->where('is_active', true)
            ->with([
                'educationProgram:id,name,total_skk_target',
                'programLevel:id,name,phase_code,sort_order,min_skk_required',
            ])
            ->withCount('activeStudents')
            ->orderBy('education_program_id')
            ->orderBy('name')
            ->get();

        $studyGroupId = $request->integer('study_group_id');
        $selectedGroup = $studyGroupId > 0
            ? $studyGroups->firstWhere('id', $studyGroupId)
            : ($studyGroups->firstWhere(static fn (StudyGroup $g): bool => str_contains((string) $g->programLevel?->phase_code, 'F12')) ?? $studyGroups->first());

        $subjects = Subject::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'group_category']);

        $subjectId = $request->integer('subject_id');
        $selectedSubject = $subjectId > 0
            ? $subjects->firstWhere('id', $subjectId)
            : $subjects->first();

        $groupStudents = $selectedGroup
            ? Student::query()
                ->where('current_study_group_id', $selectedGroup->id)
                ->where('status', 'aktif')
                ->with(['educationProgram:id,name,total_skk_target', 'currentProgramLevel:id,name,phase_code'])
                ->orderBy('full_name')
                ->get(['id', 'nis_local', 'nisn', 'full_name', 'gender', 'education_program_id', 'current_program_level_id', 'current_study_group_id'])
            : collect();

        $groupStudentIds = $groupStudents->pluck('id')->all();

        $existingUpkForSubject = ($activeYearId && $selectedSubject && $groupStudentIds !== [])
            ? UpkExamRecord::query()
                ->where('academic_year_id', $activeYearId)
                ->where('subject_id', $selectedSubject->id)
                ->whereIn('student_id', $groupStudentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $allUpkStatsByStudent = ($activeYearId && $groupStudentIds !== [])
            ? UpkExamRecord::query()
                ->where('academic_year_id', $activeYearId)
                ->whereIn('student_id', $groupStudentIds)
                ->selectRaw('student_id, COUNT(*) as subjects_count, SUM(CASE WHEN is_passed = 1 THEN 1 ELSE 0 END) as passed_count, AVG(final_upk_score) as avg_upk_score')
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id')
            : collect();

        $assessmentStatsByStudent = $groupStudentIds !== []
            ? SubjectAssessment::query()
                ->whereIn('student_id', $groupStudentIds)
                ->selectRaw('student_id, AVG(final_score) as avg_score, SUM(CASE WHEN is_skk_achieved = 1 THEN skk_earned ELSE 0 END) as earned_skk')
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id')
            : collect();

        $latestReportDecisionByStudent = $groupStudentIds !== []
            ? SemesterReport::query()
                ->whereIn('student_id', $groupStudentIds)
                ->orderByDesc('id')
                ->get(['student_id', 'promotion_decision', 'status'])
                ->unique('student_id')
                ->keyBy('student_id')
            : collect();

        $upkRows = $groupStudents->map(static function (Student $student) use ($existingUpkForSubject, $allUpkStatsByStudent): array {
            /** @var UpkExamRecord|null $upk */
            $upk = $existingUpkForSubject->get($student->id);
            $summary = $allUpkStatsByStudent->get($student->id);

            return [
                'student_id' => $student->id,
                'nis_local' => $student->nis_local,
                'nisn' => $student->nisn,
                'full_name' => $student->full_name,
                'exam_number' => $upk?->exam_number ?? '',
                'written_score' => $upk?->written_score !== null ? (float) $upk->written_score : null,
                'practical_score' => $upk?->practical_score !== null ? (float) $upk->practical_score : null,
                'final_upk_score' => $upk ? (float) $upk->final_upk_score : null,
                'is_passed' => $upk?->is_passed ?? false,
                'upk_subjects_recorded' => $summary ? (int) $summary->subjects_count : 0,
                'upk_average_overall' => $summary && $summary->avg_upk_score !== null ? round((float) $summary->avg_upk_score, 2) : null,
            ];
        })->all();

        $promotionCandidates = $groupStudents->map(static function (Student $student) use ($assessmentStatsByStudent, $latestReportDecisionByStudent): array {
            $assess = $assessmentStatsByStudent->get($student->id);
            $latestReport = $latestReportDecisionByStudent->get($student->id);

            return [
                'student_id' => $student->id,
                'nis_local' => $student->nis_local,
                'full_name' => $student->full_name,
                'current_level_name' => $student->currentProgramLevel?->name ?? '-',
                'average_score' => $assess && $assess->avg_score !== null ? round((float) $assess->avg_score, 2) : 0.0,
                'earned_skk' => $assess ? (int) $assess->earned_skk : 0,
                'latest_promotion_decision' => $latestReport?->promotion_decision,
            ];
        })->all();

        $targetProgramLevels = $selectedGroup
            ? ProgramLevel::query()
                ->where('education_program_id', $selectedGroup->education_program_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'phase_code', 'min_skk_required'])
                ->map(static fn (ProgramLevel $l): array => [
                    'id' => $l->id,
                    'name' => $l->name,
                    'phase_code' => $l->phase_code,
                    'min_skk_required' => $l->min_skk_required,
                ])->all()
            : [];

        $targetStudyGroups = $selectedGroup
            ? $studyGroups
                ->filter(static fn (StudyGroup $g): bool => $g->education_program_id === $selectedGroup->education_program_id && $g->id !== $selectedGroup->id)
                ->values()
                ->map(static fn (StudyGroup $g): array => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'code' => $g->code,
                    'program_level_id' => $g->program_level_id,
                    'level_name' => $g->programLevel?->name ?? '-',
                    'active_students_count' => (int) $g->active_students_count,
                    'capacity' => $g->capacity,
                ])->all()
            : [];

        $graduationCandidates = $groupStudents->map(static function (Student $student) use ($assessmentStatsByStudent, $allUpkStatsByStudent): array {
            $assess = $assessmentStatsByStudent->get($student->id);
            $upk = $allUpkStatsByStudent->get($student->id);

            $reportAvg = $assess && $assess->avg_score !== null ? round((float) $assess->avg_score, 2) : 0.0;
            $upkAvg = $upk && $upk->avg_upk_score !== null ? round((float) $upk->avg_upk_score, 2) : 0.0;
            $upkCount = $upk ? (int) $upk->subjects_count : 0;
            $predictedFinal = $upkCount > 0
                ? round(($reportAvg * 0.60) + ($upkAvg * 0.40), 2)
                : $reportAvg;

            return [
                'student_id' => $student->id,
                'nis_local' => $student->nis_local,
                'nisn' => $student->nisn,
                'full_name' => $student->full_name,
                'program_name' => $student->educationProgram?->name ?? '-',
                'level_name' => $student->currentProgramLevel?->name ?? '-',
                'report_average_score' => $reportAvg,
                'upk_average_score' => $upkAvg,
                'upk_subjects_count' => $upkCount,
                'predicted_final_score' => $predictedFinal,
                'total_skk_earned' => $assess ? (int) $assess->earned_skk : 0,
                'skk_target_required' => $student->educationProgram?->total_skk_target ?? 0,
            ];
        })->all();

        $graduationRecords = GraduationRecord::query()
            ->with([
                'student:id,nis_local,nisn,full_name',
                'educationProgram:id,name',
                'finalStudyGroup:id,name',
                'academicYear:id,name',
                'verification:id,verification_code,status,scan_count',
            ])
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->orderByDesc('graduation_date')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (GraduationRecord $rec): array => [
                'id' => $rec->id,
                'skl_number' => $rec->skl_number,
                'exam_participant_number' => $rec->exam_participant_number,
                'student_id' => $rec->student_id,
                'nis_local' => $rec->student?->nis_local ?? '-',
                'nisn' => $rec->student?->nisn,
                'student_name' => $rec->student?->full_name ?? '-',
                'program_name' => $rec->educationProgram?->name ?? '-',
                'final_study_group_name' => $rec->finalStudyGroup?->name ?? '-',
                'academic_year_name' => $rec->academicYear?->name ?? '-',
                'report_average_score' => (float) $rec->report_average_score,
                'upk_average_score' => (float) $rec->upk_average_score,
                'final_graduation_score' => (float) $rec->final_graduation_score,
                'total_skk_earned' => $rec->total_skk_earned,
                'skk_target_required' => $rec->skk_target_required,
                'decision' => $rec->decision,
                'graduation_date' => $rec->graduation_date->toDateString(),
                'plenary_meeting_date' => $rec->plenary_meeting_date?->toDateString(),
                'diploma_serial_number' => $rec->diploma_serial_number ?? '',
                'diploma_issued_date' => $rec->diploma_issued_date?->toDateString() ?? '',
                'verification_code' => $rec->verification?->verification_code,
                'verification_url' => $rec->verification
                    ? route('public.verification.show', ['code' => $rec->verification->verification_code])
                    : null,
                'skl_pdf_url' => route('admin.upk-graduation.skl-pdf', $rec),
                'update_diploma_url' => route('admin.upk-graduation.update-diploma', $rec),
            ])->all();

        return Inertia::render('admin/Assessments/UpkAndGraduation', [
            'activeTab' => $activeTab,
            'canManageUpk' => $canManageUpk,
            'canManageGraduation' => $canManageGraduation,
            'academicYears' => $academicYears,
            'studyGroups' => $studyGroups->map(static fn (StudyGroup $g): array => [
                'id' => $g->id,
                'code' => $g->code,
                'name' => $g->name,
                'program_name' => $g->educationProgram?->name ?? '-',
                'level_name' => $g->programLevel?->name ?? '-',
                'phase_code' => $g->programLevel?->phase_code ?? '-',
                'active_students_count' => (int) $g->active_students_count,
                'capacity' => $g->capacity,
            ])->all(),
            'subjects' => $subjects,
            'filters' => [
                'academic_year_id' => $activeYearId ?? '',
                'study_group_id' => $selectedGroup?->id ?? '',
                'subject_id' => $selectedSubject?->id ?? '',
            ],
            'selectedGroupInfo' => $selectedGroup ? [
                'id' => $selectedGroup->id,
                'name' => $selectedGroup->name,
                'program_name' => $selectedGroup->educationProgram?->name ?? '-',
                'level_name' => $selectedGroup->programLevel?->name ?? '-',
            ] : null,
            'upkRows' => $upkRows,
            'promotionCandidates' => $promotionCandidates,
            'targetProgramLevels' => $targetProgramLevels,
            'targetStudyGroups' => $targetStudyGroups,
            'graduationCandidates' => $graduationCandidates,
            'graduationRecords' => $graduationRecords,
        ]);
    }

    public function saveUpk(
        SaveUpkExamScoresRequest $request,
        SaveUpkExamScoresAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $academicYear = AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);
        $subject = Subject::query()->findOrFail((int) $validated['subject_id']);

        $saved = $action->execute(
            academicYear: $academicYear,
            subject: $subject,
            actor: $request->user(),
            rows: $validated['rows'],
            passingThreshold: (float) ($validated['passing_threshold'] ?? 70.0),
        );

        return back()->with('success', "{$saved} nilai Ujian Pendidikan Kesetaraan (UPK) mata pelajaran {$subject->name} berhasil disimpan.");
    }

    public function promoteMass(
        ExecuteMassPromotionRequest $request,
        ExecuteMassPromotionAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $fromGroup = StudyGroup::query()->findOrFail((int) $validated['from_study_group_id']);
        $targetLevel = ProgramLevel::query()->findOrFail((int) $validated['target_program_level_id']);
        $toGroup = StudyGroup::query()->findOrFail((int) $validated['to_study_group_id']);

        $count = $action->execute(
            fromGroup: $fromGroup,
            targetLevel: $targetLevel,
            toGroup: $toGroup,
            studentIds: array_map('intval', $validated['student_ids']),
            effectiveDate: $validated['effective_date'],
            reason: $validated['reason'],
            actor: $request->user(),
        );

        return back()->with('success', "{$count} Warga Belajar berhasil dinaikkan ke {$targetLevel->name} ({$toGroup->name}).");
    }

    public function graduateMass(
        ExecuteMassGraduationRequest $request,
        ExecuteMassGraduationAction $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $academicYear = AcademicYear::query()->findOrFail((int) $validated['academic_year_id']);

        $diplomaSerials = [];
        if (isset($validated['diploma_serials']) && is_array($validated['diploma_serials'])) {
            foreach ($validated['diploma_serials'] as $studentId => $serial) {
                $diplomaSerials[(int) $studentId] = $serial !== null ? (string) $serial : null;
            }
        }

        $records = $action->execute(
            academicYear: $academicYear,
            studentIds: array_map('intval', $validated['student_ids']),
            graduationDate: $validated['graduation_date'],
            plenaryMeetingDate: $validated['plenary_meeting_date'] ?? null,
            notes: $validated['notes'] ?? null,
            actor: $request->user(),
            diplomaSerialsByStudentId: $diplomaSerials,
        );

        $count = count($records);

        return back()->with('success', "{$count} Warga Belajar resmi ditetapkan LULUS beserta penerbitan SKL & QR verifikasi publik.");
    }

    public function updateDiploma(
        UpdateDiplomaSerialRequest $request,
        GraduationRecord $graduationRecord,
        ExecuteMassGraduationAction $action,
    ): RedirectResponse {
        $validated = $request->validated();

        $action->updateDiplomaSerial(
            record: $graduationRecord,
            diplomaSerialNumber: $validated['diploma_serial_number'] ?? null,
            diplomaIssuedDate: $validated['diploma_issued_date'] ?? null,
        );

        return back()->with('success', "Nomor Seri Ijazah untuk SKL {$graduationRecord->skl_number} berhasil diperbarui dan disinkronkan ke Buku Induk & QR Verifikasi.");
    }

    public function sklPdf(GraduationRecord $graduationRecord, SklTranscriptPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $graduationRecord);

        return $pdfService->render($graduationRecord);
    }
}

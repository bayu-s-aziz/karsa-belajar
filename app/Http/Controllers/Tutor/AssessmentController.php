<?php

namespace App\Http\Controllers\Tutor;

use App\Actions\Assessments\GenerateAndPublishSemesterReportAction;
use App\Actions\Assessments\SaveSubjectAssessmentsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tutor\SaveHomeroomNotesRequest;
use App\Http\Requests\Tutor\SaveSubjectAssessmentsRequest;
use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\Student;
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

class AssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $tutor = $request->user()->tutor;

        $activeSemester = Semester::query()
            ->with('academicYear:id,name')
            ->where('is_active', true)
            ->first()
            ?? Semester::query()->with('academicYear:id,name')->latest('starts_on')->first();

        $teachingAssignments = [];
        $homeroomGroups = [];

        if ($tutor && $activeSemester) {
            $assignments = TeachingAssignment::query()
                ->where('tutor_id', $tutor->id)
                ->where('semester_id', $activeSemester->id)
                ->where('is_active', true)
                ->with([
                    'studyGroup.educationProgram:id,name',
                    'studyGroup.programLevel:id,name,phase_code',
                    'subject:id,code,name,group_category',
                ])
                ->orderBy('study_group_id')
                ->get();

            $assignmentIds = $assignments->pluck('id')->all();
            $groupIds = $assignments->pluck('study_group_id')->unique()->values()->all();

            $studentCountsByGroup = $groupIds !== []
                ? Student::query()
                    ->where('status', 'aktif')
                    ->whereIn('current_study_group_id', $groupIds)
                    ->selectRaw('current_study_group_id, COUNT(*) as total')
                    ->groupBy('current_study_group_id')
                    ->pluck('total', 'current_study_group_id')
                : collect();

            $assessmentStats = $assignmentIds !== []
                ? SubjectAssessment::query()
                    ->whereIn('teaching_assignment_id', $assignmentIds)
                    ->selectRaw('teaching_assignment_id, COUNT(*) as graded_count, AVG(final_score) as avg_score, SUM(CASE WHEN is_skk_achieved = 1 THEN 1 ELSE 0 END) as skk_achieved_count, SUM(CASE WHEN is_locked = 1 THEN 1 ELSE 0 END) as locked_count')
                    ->groupBy('teaching_assignment_id')
                    ->get()
                    ->keyBy('teaching_assignment_id')
                : collect();

            $teachingAssignments = $assignments->map(static function (TeachingAssignment $assignment) use ($studentCountsByGroup, $assessmentStats): array {
                $stat = $assessmentStats->get($assignment->id);

                return [
                    'id' => $assignment->id,
                    'study_group_id' => $assignment->study_group_id,
                    'study_group_name' => $assignment->studyGroup?->name ?? '-',
                    'study_group_code' => $assignment->studyGroup?->code ?? '-',
                    'program_name' => $assignment->studyGroup?->educationProgram?->name ?? '-',
                    'level_name' => $assignment->studyGroup?->programLevel?->name ?? '-',
                    'subject_code' => $assignment->subject?->code ?? '-',
                    'subject_name' => $assignment->subject?->name ?? '-',
                    'subject_category' => $assignment->subject?->group_category ?? 'umum',
                    'skk_weight' => $assignment->skk_weight,
                    'students_count' => (int) ($studentCountsByGroup->get($assignment->study_group_id) ?? 0),
                    'graded_count' => $stat ? (int) $stat->graded_count : 0,
                    'skk_achieved_count' => $stat ? (int) $stat->skk_achieved_count : 0,
                    'locked_count' => $stat ? (int) $stat->locked_count : 0,
                    'average_score' => $stat && $stat->avg_score !== null ? round((float) $stat->avg_score, 2) : null,
                    'gradebook_url' => route('tutor.assessments.gradebook', $assignment),
                ];
            })->all();

            $homeroomCollection = StudyGroup::query()
                ->where('homeroom_tutor_id', $tutor->id)
                ->where('is_active', true)
                ->with(['educationProgram:id,name', 'programLevel:id,name,phase_code'])
                ->orderBy('name')
                ->get();

            $homeroomIds = $homeroomCollection->pluck('id')->all();

            if ($homeroomIds !== []) {
                $homeroomStudentsByGroup = Student::query()
                    ->where('status', 'aktif')
                    ->whereIn('current_study_group_id', $homeroomIds)
                    ->orderBy('full_name')
                    ->get(['id', 'nis_local', 'full_name', 'current_study_group_id'])
                    ->groupBy('current_study_group_id');

                $reportsByStudent = SemesterReport::query()
                    ->where('semester_id', $activeSemester->id)
                    ->whereIn('study_group_id', $homeroomIds)
                    ->with('verification:id,verification_code,status')
                    ->get()
                    ->keyBy('student_id');

                $homeroomGroups = $homeroomCollection->map(static function (StudyGroup $group) use ($homeroomStudentsByGroup, $reportsByStudent): array {
                    $students = $homeroomStudentsByGroup->get($group->id, collect());

                    return [
                        'id' => $group->id,
                        'code' => $group->code,
                        'name' => $group->name,
                        'program_name' => $group->educationProgram?->name ?? '-',
                        'level_name' => $group->programLevel?->name ?? '-',
                        'save_url' => route('tutor.assessments.homeroom.save', $group),
                        'students' => $students->map(static function (Student $student) use ($reportsByStudent): array {
                            /** @var SemesterReport|null $report */
                            $report = $reportsByStudent->get($student->id);

                            return [
                                'student_id' => $student->id,
                                'nis_local' => $student->nis_local,
                                'full_name' => $student->full_name,
                                'report_id' => $report?->id,
                                'report_number' => $report?->report_number,
                                'status' => $report?->status ?? 'belum_dikompilasi',
                                'average_score' => $report ? (float) $report->average_score : null,
                                'total_skk_earned' => $report?->total_skk_earned ?? 0,
                                'total_skk_load' => $report?->total_skk_load ?? 0,
                                'homeroom_notes' => $report?->homeroom_notes ?? 'Terus tingkatkan kemandirian belajar dan ketuntasan SKK pada semester berikutnya.',
                                'promotion_decision' => $report?->promotion_decision ?? 'lanjut_semester',
                                'verification_code' => $report?->verification?->verification_code,
                                'pdf_url' => $report ? route('tutor.assessments.erapor.pdf', $report) : null,
                            ];
                        })->all(),
                    ];
                })->all();
            }
        }

        return Inertia::render('tutor/Assessments/Index', [
            'activeSemester' => $activeSemester ? [
                'id' => $activeSemester->id,
                'label' => ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name,
            ] : null,
            'teachingAssignments' => $teachingAssignments,
            'homeroomGroups' => $homeroomGroups,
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
                portal: 'tutor',
                backUrl: route('tutor.assessments.index'),
                saveUrl: route('tutor.assessments.save', $teachingAssignment),
            ),
        );
    }

    public function save(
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

        return back()->with('success', "{$savedCount} nilai Warga Belajar berhasil disimpan beserta predikat, deskripsi capaian kompetensi, dan ketuntasan SKK.");
    }

    public function saveHomeroomNotes(
        SaveHomeroomNotesRequest $request,
        StudyGroup $studyGroup,
        GenerateAndPublishSemesterReportAction $reportAction,
    ): RedirectResponse {
        Gate::authorize('manageHomeroomReport', [SubjectAssessment::class, $studyGroup]);

        $validated = $request->validated();
        $semester = isset($validated['semester_id']) && $validated['semester_id']
            ? Semester::query()->findOrFail((int) $validated['semester_id'])
            : Semester::query()->where('is_active', true)->firstOrFail();

        $reportAction->compileStudyGroupDrafts($semester, $studyGroup);

        $canEditPublished = $request->user()->can('erapor.publish');
        $updated = 0;

        foreach ($validated['rows'] as $row) {
            $report = SemesterReport::query()
                ->where('semester_id', $semester->id)
                ->where('study_group_id', $studyGroup->id)
                ->where('student_id', (int) $row['student_id'])
                ->first();

            if (! $report) {
                continue;
            }

            if ($report->status !== 'draft' && ! $canEditPublished) {
                continue;
            }

            $report->update([
                'homeroom_notes' => $row['homeroom_notes'] !== null ? trim((string) $row['homeroom_notes']) : null,
                'promotion_decision' => $row['promotion_decision'],
            ]);
            $updated++;
        }

        return back()->with('success', "Catatan Wali Rombel dan rekomendasi semester untuk {$updated} Warga Belajar berhasil disimpan.");
    }

    public function eraporPdf(SemesterReport $report, EraporPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $report);

        return $pdfService->render($report);
    }
}

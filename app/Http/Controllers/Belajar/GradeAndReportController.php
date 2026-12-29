<?php

namespace App\Http\Controllers\Belajar;

use App\Http\Controllers\Controller;
use App\Models\GraduationRecord;
use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\SubjectAssessment;
use App\Models\UpkExamRecord;
use App\Services\EraporPdfService;
use App\Services\SklTranscriptPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class GradeAndReportController extends Controller
{
    public function index(Request $request): Response
    {
        $linkedStudents = $this->resolveLinkedStudents($request);
        $requestedWbId = $request->integer('wb');
        $selectedStudent = $requestedWbId > 0
            ? ($linkedStudents->firstWhere('id', $requestedWbId) ?? $linkedStudents->first())
            : $linkedStudents->first();

        $activeSemester = Semester::query()->with('academicYear:id,name')->where('is_active', true)->first();

        $subjectAssessments = [];
        $publishedReports = [];
        $upkRecords = [];
        $graduation = null;
        $skkSummary = [
            'semester_earned' => 0,
            'semester_load' => 0,
            'cumulative_earned' => 0,
            'level_min_required' => 0,
            'program_target' => 0,
            'average_score' => 0.0,
        ];

        if ($selectedStudent) {
            $allAssessments = SubjectAssessment::query()
                ->where('student_id', $selectedStudent->id)
                ->with([
                    'teachingAssignment.subject:id,code,name,group_category,sort_order',
                    'teachingAssignment.tutor:id,full_name,front_title,back_title',
                    'teachingAssignment.semester.academicYear:id,name',
                ])
                ->get();

            $activeSemesterAssessments = $activeSemester
                ? $allAssessments->filter(static fn (SubjectAssessment $a): bool => $a->teachingAssignment?->semester_id === $activeSemester->id)->values()
                : $allAssessments;

            if ($activeSemesterAssessments->isEmpty() && $allAssessments->isNotEmpty()) {
                $latestSemesterId = $allAssessments->max(static fn (SubjectAssessment $a): int => (int) ($a->teachingAssignment?->semester_id ?? 0));
                $activeSemesterAssessments = $allAssessments->filter(static fn (SubjectAssessment $a): bool => (int) ($a->teachingAssignment?->semester_id ?? 0) === $latestSemesterId)->values();
            }

            $activeSemesterAssessments = $activeSemesterAssessments->sortBy(static fn (SubjectAssessment $a): string => sprintf(
                '%03d-%s',
                $a->teachingAssignment?->subject?->sort_order ?? 999,
                $a->teachingAssignment?->subject?->name ?? '',
            ))->values();

            $subjectAssessments = $activeSemesterAssessments->map(static fn (SubjectAssessment $a): array => [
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
            ])->all();

            $skkSummary = [
                'semester_earned' => (int) $activeSemesterAssessments->sum('skk_earned'),
                'semester_load' => (int) $activeSemesterAssessments->sum(static fn (SubjectAssessment $a): int => $a->teachingAssignment?->skk_weight ?? 0),
                'cumulative_earned' => (int) $allAssessments->where('is_skk_achieved', true)->sum('skk_earned'),
                'level_min_required' => $selectedStudent->currentProgramLevel?->min_skk_required ?? 0,
                'program_target' => $selectedStudent->educationProgram?->total_skk_target ?? 0,
                'average_score' => $activeSemesterAssessments->isNotEmpty()
                    ? round((float) $activeSemesterAssessments->avg('final_score'), 2)
                    : 0.0,
            ];

            $publishedReports = SemesterReport::query()
                ->where('student_id', $selectedStudent->id)
                ->where('status', 'terbit')
                ->with([
                    'academicYear:id,name',
                    'semester:id,name',
                    'studyGroup:id,name',
                    'programLevel:id,name',
                    'verification:id,verification_code,status',
                ])
                ->orderByDesc('issued_date')
                ->orderByDesc('id')
                ->get()
                ->map(static fn (SemesterReport $r): array => [
                    'id' => $r->id,
                    'report_number' => $r->report_number,
                    'semester_label' => ($r->academicYear?->name ?? '').' — '.($r->semester?->name ?? ''),
                    'study_group_name' => $r->studyGroup?->name ?? '-',
                    'level_name' => $r->programLevel?->name ?? '-',
                    'average_score' => (float) $r->average_score,
                    'total_skk_earned' => $r->total_skk_earned,
                    'total_skk_load' => $r->total_skk_load,
                    'cumulative_skk_earned' => $r->cumulative_skk_earned,
                    'promotion_decision' => $r->promotion_decision,
                    'homeroom_notes' => $r->homeroom_notes,
                    'issued_date' => $r->issued_date?->toDateString(),
                    'verification_code' => $r->verification?->verification_code,
                    'verification_url' => $r->verification
                        ? route('public.verification.show', ['code' => $r->verification->verification_code])
                        : null,
                    'pdf_url' => route('belajar.grades.erapor-pdf', $r),
                ])->all();

            $upkRecords = UpkExamRecord::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['academicYear:id,name', 'subject:id,code,name'])
                ->orderByDesc('academic_year_id')
                ->orderBy('subject_id')
                ->get()
                ->map(static fn (UpkExamRecord $u): array => [
                    'id' => $u->id,
                    'academic_year_name' => $u->academicYear?->name ?? '-',
                    'subject_code' => $u->subject?->code ?? '-',
                    'subject_name' => $u->subject?->name ?? '-',
                    'exam_number' => $u->exam_number,
                    'written_score' => $u->written_score !== null ? (float) $u->written_score : null,
                    'practical_score' => $u->practical_score !== null ? (float) $u->practical_score : null,
                    'final_upk_score' => (float) $u->final_upk_score,
                    'is_passed' => $u->is_passed,
                ])->all();

            $gradRecord = GraduationRecord::query()
                ->where('student_id', $selectedStudent->id)
                ->where('decision', 'lulus')
                ->with(['academicYear:id,name', 'educationProgram:id,name', 'verification:id,verification_code,status'])
                ->first();

            if ($gradRecord) {
                $graduation = [
                    'id' => $gradRecord->id,
                    'skl_number' => $gradRecord->skl_number,
                    'academic_year_name' => $gradRecord->academicYear?->name ?? '-',
                    'program_name' => $gradRecord->educationProgram?->name ?? '-',
                    'report_average_score' => (float) $gradRecord->report_average_score,
                    'upk_average_score' => (float) $gradRecord->upk_average_score,
                    'final_graduation_score' => (float) $gradRecord->final_graduation_score,
                    'total_skk_earned' => $gradRecord->total_skk_earned,
                    'skk_target_required' => $gradRecord->skk_target_required,
                    'graduation_date' => $gradRecord->graduation_date->toDateString(),
                    'diploma_serial_number' => $gradRecord->diploma_serial_number,
                    'verification_code' => $gradRecord->verification?->verification_code,
                    'verification_url' => $gradRecord->verification
                        ? route('public.verification.show', ['code' => $gradRecord->verification->verification_code])
                        : null,
                    'skl_pdf_url' => route('belajar.grades.skl-pdf', $gradRecord),
                ];
            }
        }

        return Inertia::render('belajar/GradesAndReports', [
            'activeSemesterLabel' => $activeSemester
                ? ($activeSemester->academicYear?->name ?? '').' — '.$activeSemester->name
                : null,
            'linkedStudents' => $linkedStudents->map(static fn (Student $s): array => [
                'id' => $s->id,
                'nis_local' => $s->nis_local,
                'full_name' => $s->full_name,
                'program_name' => $s->educationProgram?->name ?? '-',
                'study_group_name' => $s->currentStudyGroup?->name,
                'level_name' => $s->currentProgramLevel?->name ?? '-',
                'status' => $s->status,
            ])->all(),
            'selectedStudentId' => $selectedStudent?->id,
            'skkSummary' => $skkSummary,
            'subjectAssessments' => $subjectAssessments,
            'publishedReports' => $publishedReports,
            'upkRecords' => $upkRecords,
            'graduation' => $graduation,
        ]);
    }

    public function eraporPdf(SemesterReport $report, EraporPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $report);

        return $pdfService->render($report);
    }

    public function sklPdf(GraduationRecord $graduationRecord, SklTranscriptPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $graduationRecord);

        return $pdfService->render($graduationRecord);
    }

    /**
     * @return Collection<int, Student>
     */
    private function resolveLinkedStudents(Request $request): Collection
    {
        $user = $request->user();
        if ($user->student) {
            return collect([$user->student->load([
                'educationProgram:id,name,total_skk_target',
                'currentProgramLevel:id,name,phase_code,min_skk_required',
                'currentStudyGroup:id,name',
            ])]);
        }

        return $user->guardianLinks()
            ->with([
                'student.educationProgram:id,name,total_skk_target',
                'student.currentProgramLevel:id,name,phase_code,min_skk_required',
                'student.currentStudyGroup:id,name',
            ])
            ->get()
            ->pluck('student')
            ->filter()
            ->values();
    }
}

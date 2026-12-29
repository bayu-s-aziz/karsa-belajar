<?php

namespace App\Actions\Assessments;

use App\Models\DocumentVerification;
use App\Models\InstitutionProfile;
use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudyGroup;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;

class GenerateAndPublishSemesterReportAction
{
    public function __construct(
        private readonly SequenceGeneratorService $sequence,
    ) {}

    public function compileStudyGroupDrafts(Semester $semester, StudyGroup $studyGroup): int
    {
        return DB::transaction(function () use ($semester, $studyGroup): int {
            $assignments = TeachingAssignment::query()
                ->where('semester_id', $semester->id)
                ->where('study_group_id', $studyGroup->id)
                ->where('is_active', true)
                ->get(['id', 'skk_weight']);

            $assignmentIds = $assignments->pluck('id')->all();
            $totalSkkLoad = (int) $assignments->sum('skk_weight');

            $students = Student::query()
                ->where('current_study_group_id', $studyGroup->id)
                ->where('status', 'aktif')
                ->orderBy('full_name')
                ->get();

            $yearPart = $semester->starts_on->format('Y').$semester->term_number;
            $compiled = 0;

            foreach ($students as $student) {
                $semesterScores = $assignmentIds !== []
                    ? SubjectAssessment::query()
                        ->whereIn('teaching_assignment_id', $assignmentIds)
                        ->where('student_id', $student->id)
                        ->get(['final_score', 'skk_earned'])
                    : collect();

                $avgScore = $semesterScores->isNotEmpty()
                    ? round((float) $semesterScores->avg('final_score'), 2)
                    : 0.0;
                $skkEarnedSemester = (int) $semesterScores->sum('skk_earned');
                $cumulativeSkk = (int) SubjectAssessment::query()
                    ->where('student_id', $student->id)
                    ->where('is_skk_achieved', true)
                    ->sum('skk_earned');

                $attendances = $assignmentIds !== []
                    ? StudentAttendance::query()
                        ->where('student_id', $student->id)
                        ->whereHas('journal', fn ($q) => $q->whereIn('teaching_assignment_id', $assignmentIds))
                        ->get(['status'])
                    : collect();

                $existing = SemesterReport::query()
                    ->where('student_id', $student->id)
                    ->where('semester_id', $semester->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'academic_year_id' => $semester->academic_year_id,
                        'study_group_id' => $studyGroup->id,
                        'program_level_id' => $student->current_program_level_id,
                        'average_score' => $avgScore,
                        'total_skk_load' => $totalSkkLoad,
                        'total_skk_earned' => $skkEarnedSemester,
                        'cumulative_skk_earned' => $cumulativeSkk,
                        'present_days' => $attendances->where('status', 'hadir')->count(),
                        'excused_days' => $attendances->where('status', 'izin')->count(),
                        'sick_days' => $attendances->where('status', 'sakit')->count(),
                        'absent_days' => $attendances->where('status', 'alfa')->count(),
                    ]);
                } else {
                    do {
                        $reportNumber = $this->sequence->nextCode('RPR', $yearPart, 4);
                    } while (SemesterReport::query()->where('report_number', $reportNumber)->exists());

                    SemesterReport::query()->create([
                        'student_id' => $student->id,
                        'academic_year_id' => $semester->academic_year_id,
                        'semester_id' => $semester->id,
                        'study_group_id' => $studyGroup->id,
                        'program_level_id' => $student->current_program_level_id,
                        'report_number' => $reportNumber,
                        'average_score' => $avgScore,
                        'total_skk_load' => $totalSkkLoad,
                        'total_skk_earned' => $skkEarnedSemester,
                        'cumulative_skk_earned' => $cumulativeSkk,
                        'present_days' => $attendances->where('status', 'hadir')->count(),
                        'excused_days' => $attendances->where('status', 'izin')->count(),
                        'sick_days' => $attendances->where('status', 'sakit')->count(),
                        'absent_days' => $attendances->where('status', 'alfa')->count(),
                        'homeroom_notes' => 'Terus tingkatkan kemandirian belajar dan ketuntasan SKK pada semester berikutnya.',
                        'promotion_decision' => 'lanjut_semester',
                        'status' => 'draft',
                        'issued_date' => $semester->report_date?->toDateString() ?? now()->toDateString(),
                    ]);
                }

                $compiled++;
            }

            return $compiled;
        });
    }

    /**
     * @param  array{
     *     homeroom_notes?: ?string,
     *     promotion_decision?: ?string,
     *     issued_date?: ?string
     * }  $meta
     */
    public function publish(SemesterReport $report, User $actor, array $meta = []): SemesterReport
    {
        return DB::transaction(function () use ($report, $actor, $meta): SemesterReport {
            $report->loadMissing(['student.educationProgram', 'semester.academicYear', 'studyGroup', 'programLevel']);
            $profile = InstitutionProfile::query()->first();

            // Refresh angka dari penilaian & presensi terbaru sebelum terbit
            $assignmentIds = TeachingAssignment::query()
                ->where('semester_id', $report->semester_id)
                ->where('study_group_id', $report->study_group_id)
                ->where('is_active', true)
                ->pluck('id')
                ->all();

            $totalSkkLoad = (int) TeachingAssignment::query()
                ->whereIn('id', $assignmentIds)
                ->sum('skk_weight');

            $scores = $assignmentIds !== []
                ? SubjectAssessment::query()
                    ->whereIn('teaching_assignment_id', $assignmentIds)
                    ->where('student_id', $report->student_id)
                    ->get(['final_score', 'skk_earned'])
                : collect();

            $avgScore = $scores->isNotEmpty() ? round((float) $scores->avg('final_score'), 2) : (float) $report->average_score;
            $skkEarned = $scores->isNotEmpty() ? (int) $scores->sum('skk_earned') : $report->total_skk_earned;
            $cumulativeSkk = max(
                $skkEarned,
                (int) SubjectAssessment::query()
                    ->where('student_id', $report->student_id)
                    ->where('is_skk_achieved', true)
                    ->sum('skk_earned'),
            );

            $issuedDate = $meta['issued_date'] ?? $report->issued_date?->toDateString() ?? $report->semester?->report_date?->toDateString() ?? now()->toDateString();

            $verificationCode = 'KRS-'.str_replace('-', '', $report->report_number);
            $verification = DocumentVerification::query()->updateOrCreate(
                ['verification_code' => $verificationCode],
                [
                    'document_type' => 'rapor',
                    'verifiable_type' => SemesterReport::class,
                    'verifiable_id' => $report->id,
                    'document_number' => $report->report_number,
                    'holder_name' => $report->student?->full_name ?? '-',
                    'holder_identifier_masked' => sprintf(
                        'NIS %s • %s',
                        $report->student?->nis_local ?? '-',
                        $report->student?->educationProgram?->name ?? '-',
                    ),
                    'summary_json' => [
                        'Periode' => ($report->semester?->academicYear?->name ?? '').' — '.($report->semester?->name ?? ''),
                        'Rombel' => $report->studyGroup?->name ?? '-',
                        'Fase' => $report->programLevel?->name ?? '-',
                        'Rata-Rata Nilai' => number_format($avgScore, 2),
                        'SKK Tuntas Semester' => "{$skkEarned} / {$totalSkkLoad} SKK",
                        'Kumulatif SKK' => "{$cumulativeSkk} SKK",
                    ],
                    'issued_at' => now(),
                    'signer_name' => $profile?->headmaster_name ?? 'Ketua PKBM',
                    'signer_role' => 'Ketua '.($profile?->short_name ?? 'PKBM Karsa Belajar'),
                    'status' => 'valid',
                    'revoked_reason' => null,
                ],
            );

            $report->update([
                'average_score' => $avgScore,
                'total_skk_load' => $totalSkkLoad > 0 ? $totalSkkLoad : $report->total_skk_load,
                'total_skk_earned' => $skkEarned,
                'cumulative_skk_earned' => $cumulativeSkk,
                'homeroom_notes' => array_key_exists('homeroom_notes', $meta) ? $meta['homeroom_notes'] : $report->homeroom_notes,
                'promotion_decision' => array_key_exists('promotion_decision', $meta) ? $meta['promotion_decision'] : ($report->promotion_decision ?? 'lanjut_semester'),
                'issued_date' => $issuedDate,
                'status' => 'terbit',
                'published_by' => $actor->id,
                'published_at' => now(),
                'document_verification_id' => $verification->id,
            ]);

            return $report->fresh(['verification']);
        });
    }

    public function revoke(SemesterReport $report, string $reason): SemesterReport
    {
        return DB::transaction(function () use ($report, $reason): SemesterReport {
            $report->loadMissing('verification');

            $report->update([
                'status' => 'dicabut',
            ]);

            if ($report->verification) {
                $report->verification->update([
                    'status' => 'dicabut',
                    'revoked_reason' => trim($reason),
                ]);
            }

            return $report->fresh(['verification']);
        });
    }
}

<?php

namespace App\Actions\Assessments;

use App\Models\AcademicYear;
use App\Models\DocumentVerification;
use App\Models\GraduationRecord;
use App\Models\InstitutionProfile;
use App\Models\Student;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroupEnrollment;
use App\Models\SubjectAssessment;
use App\Models\UpkExamRecord;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExecuteMassGraduationAction
{
    public function __construct(
        private readonly SequenceGeneratorService $sequence,
    ) {}

    /**
     * @param  list<int>  $studentIds
     * @param  array<int, string|null>  $diplomaSerialsByStudentId
     * @return list<GraduationRecord>
     */
    public function execute(
        AcademicYear $academicYear,
        array $studentIds,
        string $graduationDate,
        ?string $plenaryMeetingDate,
        ?string $notes,
        User $actor,
        array $diplomaSerialsByStudentId = [],
    ): array {
        $profile = InstitutionProfile::query()->first();

        return DB::transaction(function () use ($academicYear, $studentIds, $graduationDate, $plenaryMeetingDate, $notes, $actor, $diplomaSerialsByStudentId, $profile): array {
            $students = Student::query()
                ->with(['educationProgram', 'currentProgramLevel'])
                ->whereIn('id', $studentIds)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            if ($students->isEmpty()) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Pilih minimal satu Warga Belajar aktif untuk ditetapkan kelulusannya.',
                ]);
            }

            $year = date('Y', strtotime($graduationDate));
            $records = [];

            foreach ($students as $student) {
                $reportAvg = round((float) SubjectAssessment::query()
                    ->where('student_id', $student->id)
                    ->avg('final_score'), 2);

                $upkRecords = UpkExamRecord::query()
                    ->where('academic_year_id', $academicYear->id)
                    ->where('student_id', $student->id)
                    ->get();

                $upkAvg = $upkRecords->isNotEmpty()
                    ? round((float) $upkRecords->avg('final_upk_score'), 2)
                    : 0.0;

                $finalGradScore = $upkRecords->isNotEmpty()
                    ? round(($reportAvg * 0.60) + ($upkAvg * 0.40), 2)
                    : $reportAvg;

                $totalSkkEarned = (int) SubjectAssessment::query()
                    ->where('student_id', $student->id)
                    ->where('is_skk_achieved', true)
                    ->sum('skk_earned');

                $examParticipantNumber = $upkRecords->firstWhere('exam_number', '!=', null)?->exam_number;

                $diplomaSerial = isset($diplomaSerialsByStudentId[$student->id]) && trim((string) $diplomaSerialsByStudentId[$student->id]) !== ''
                    ? trim((string) $diplomaSerialsByStudentId[$student->id])
                    : null;

                do {
                    $rawCode = $this->sequence->nextCode('SKL', $year, 4);
                    $parts = explode('-', $rawCode);
                    $seqPart = end($parts);
                    $sklNumber = "421.9/{$seqPart}/SKL-PKBM/{$year}";
                    $verificationCode = "KRS-SKL{$year}{$seqPart}";
                } while (
                    GraduationRecord::query()->where('skl_number', $sklNumber)->exists()
                    || DocumentVerification::query()->where('verification_code', $verificationCode)->exists()
                );

                $fromGroupId = $student->current_study_group_id;

                $record = GraduationRecord::query()->create([
                    'academic_year_id' => $academicYear->id,
                    'student_id' => $student->id,
                    'education_program_id' => $student->education_program_id,
                    'final_study_group_id' => $fromGroupId,
                    'skl_number' => $sklNumber,
                    'exam_participant_number' => $examParticipantNumber,
                    'report_average_score' => $reportAvg,
                    'upk_average_score' => $upkAvg,
                    'final_graduation_score' => $finalGradScore,
                    'total_skk_earned' => $totalSkkEarned,
                    'skk_target_required' => $student->educationProgram?->total_skk_target ?? 0,
                    'decision' => 'lulus',
                    'graduation_date' => $graduationDate,
                    'plenary_meeting_date' => $plenaryMeetingDate,
                    'diploma_serial_number' => $diplomaSerial,
                    'diploma_issued_date' => $diplomaSerial ? $graduationDate : null,
                    'notes' => $notes,
                    'decided_by' => $actor->id,
                ]);

                $summary = [
                    'Program' => $student->educationProgram?->name ?? '-',
                    'Keputusan' => 'LULUS Pendidikan Kesetaraan',
                    'Nilai Akhir' => number_format($finalGradScore, 2),
                    'Capaian SKK' => "{$totalSkkEarned} SKK",
                    'Tanggal Kelulusan' => $graduationDate,
                ];
                if ($diplomaSerial) {
                    $summary['Nomor Seri Ijazah'] = $diplomaSerial;
                }

                $verification = DocumentVerification::query()->create([
                    'verification_code' => $verificationCode,
                    'document_type' => 'skl',
                    'verifiable_type' => GraduationRecord::class,
                    'verifiable_id' => $record->id,
                    'document_number' => $sklNumber,
                    'holder_name' => $student->full_name,
                    'holder_identifier_masked' => sprintf(
                        'NIS %s • NISN %s',
                        $student->nis_local,
                        $student->nisn ?: '-',
                    ),
                    'summary_json' => $summary,
                    'issued_at' => now(),
                    'signer_name' => $profile?->headmaster_name ?? 'Ketua PKBM',
                    'signer_role' => 'Ketua '.($profile?->short_name ?? 'PKBM Karsa Belajar'),
                    'status' => 'valid',
                ]);

                $record->update(['document_verification_id' => $verification->id]);

                if ($fromGroupId) {
                    StudyGroupEnrollment::query()
                        ->where('student_id', $student->id)
                        ->where('study_group_id', $fromGroupId)
                        ->where('status', 'aktif')
                        ->update(['status' => 'lulus']);
                }

                $student->update([
                    'status' => 'lulus',
                    'current_study_group_id' => null,
                    'graduation_date' => $graduationDate,
                    'diploma_serial_number' => $diplomaSerial ?? $student->diploma_serial_number,
                ]);

                StudentStatusHistory::query()->create([
                    'student_id' => $student->id,
                    'academic_year_id' => $academicYear->id,
                    'previous_status' => 'aktif',
                    'new_status' => 'lulus',
                    'from_study_group_id' => $fromGroupId,
                    'to_study_group_id' => null,
                    'effective_date' => $graduationDate,
                    'reference_number' => $sklNumber,
                    'reason' => "Dinyatakan LULUS pada Rapat Pleno Kelulusan ({$sklNumber}).",
                    'recorded_by' => $actor->id,
                ]);

                $records[] = $record->fresh(['verification', 'student']);
            }

            return $records;
        });
    }

    public function updateDiplomaSerial(
        GraduationRecord $record,
        ?string $diplomaSerialNumber,
        ?string $diplomaIssuedDate,
    ): GraduationRecord {
        return DB::transaction(function () use ($record, $diplomaSerialNumber, $diplomaIssuedDate): GraduationRecord {
            $cleaned = $diplomaSerialNumber !== null && trim($diplomaSerialNumber) !== ''
                ? trim($diplomaSerialNumber)
                : null;

            $record->loadMissing(['student', 'verification']);

            $record->update([
                'diploma_serial_number' => $cleaned,
                'diploma_issued_date' => $cleaned ? ($diplomaIssuedDate ?: now()->toDateString()) : null,
            ]);

            if ($record->student) {
                $record->student->update([
                    'diploma_serial_number' => $cleaned,
                ]);
            }

            if ($record->verification) {
                $summary = $record->verification->summary_json ?? [];
                if ($cleaned) {
                    $summary['Nomor Seri Ijazah'] = $cleaned;
                } else {
                    unset($summary['Nomor Seri Ijazah']);
                }
                $record->verification->update(['summary_json' => $summary]);
            }

            return $record->fresh(['student', 'verification']);
        });
    }
}

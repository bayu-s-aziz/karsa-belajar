<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\CurriculumSkkAllocation;
use App\Models\DocumentSequence;
use App\Models\DocumentVerification;
use App\Models\EducationProgram;
use App\Models\GraduationRecord;
use App\Models\InstitutionProfile;
use App\Models\ProgramLevel;
use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\Subject;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use App\Models\Tutor;
use App\Models\UpkExamRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class AssessmentEraporAndGraduationSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('code', '2026-2027')->firstOrFail();
        $semester = Semester::query()->where('is_active', true)->firstOrFail();
        $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
        $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
        $tutorBudiUser = User::query()->where('username', 'tutor.budi')->firstOrFail();
        $profile = InstitutionProfile::query()->first();

        $groups = StudyGroup::query()->get()->keyBy('code');
        $levels = ProgramLevel::query()->get()->keyBy('code');
        $subjects = Subject::query()->get()->keyBy('code');
        $tutors = Tutor::query()->get()->keyBy('employee_number');

        $groupPcE1 = $groups['RMB-PC-E1'];
        $groupPcF12 = $groups['RMB-PC-F12'];
        $groupPbD8 = $groups['RMB-PB-D8'];
        $levelPcF12 = $levels['PC-FASE-F12'];

        // 1. Pastikan RMB-PC-F12 memiliki 3 mapel ampu (tanpa mengubah beban 8 jam/mgg Tutor Budi)
        foreach ([['PC-BIND', 'TTR-2019-002', 4, 2.0], ['PC-BING', 'TTR-2021-004', 3, 2.0]] as [$subCode, $tutCode, $skk, $hrs]) {
            if (isset($subjects[$subCode], $tutors[$tutCode])) {
                TeachingAssignment::query()->updateOrCreate(
                    [
                        'semester_id' => $semester->id,
                        'study_group_id' => $groupPcF12->id,
                        'subject_id' => $subjects[$subCode]->id,
                    ],
                    [
                        'academic_year_id' => $academicYear->id,
                        'tutor_id' => $tutors[$tutCode]->id,
                        'skk_weight' => $skk,
                        'planned_weekly_hours' => $hrs,
                        'learning_mode' => 'tutorial',
                        'is_active' => true,
                    ],
                );
            }
        }

        // 2. Tempatkan 4 WB Paket C aktif (selain Rizky Pratama 202603001) ke RMB-PC-F12 (Persiapan UPK)
        $existingF12Count = Student::query()
            ->where('current_study_group_id', $groupPcF12->id)
            ->where('status', 'aktif')
            ->count();

        if ($existingF12Count < 4) {
            $toMove = Student::query()
                ->where('current_study_group_id', $groupPcE1->id)
                ->where('status', 'aktif')
                ->where('nis_local', '!=', '202603001')
                ->orderByDesc('id')
                ->limit(4 - $existingF12Count)
                ->get();

            foreach ($toMove as $student) {
                StudyGroupEnrollment::query()
                    ->where('student_id', $student->id)
                    ->where('study_group_id', $groupPcE1->id)
                    ->delete();

                $student->update([
                    'current_program_level_id' => $levelPcF12->id,
                    'current_study_group_id' => $groupPcF12->id,
                ]);

                StudyGroupEnrollment::query()->updateOrCreate(
                    ['study_group_id' => $groupPcF12->id, 'student_id' => $student->id],
                    [
                        'enrolled_at' => '2026-07-15',
                        'status' => 'aktif',
                    ],
                );
            }
        }

        // 3. Seed Penilaian Mata Pelajaran (SubjectAssessment) untuk RMB-PC-E1, RMB-PB-D8 & RMB-PC-F12
        $cpSummaries = CurriculumSkkAllocation::query()
            ->get()
            ->keyBy(static fn (CurriculumSkkAllocation $a): string => "{$a->program_level_id}:{$a->subject_id}");

        $targetGroupIds = [$groupPcE1->id, $groupPbD8->id, $groupPcF12->id];
        $assignments = TeachingAssignment::query()
            ->where('semester_id', $semester->id)
            ->whereIn('study_group_id', $targetGroupIds)
            ->where('is_active', true)
            ->with(['studyGroup', 'subject', 'tutor'])
            ->get();

        foreach ($assignments as $assignment) {
            $students = Student::query()
                ->where('current_study_group_id', $assignment->study_group_id)
                ->where('status', 'aktif')
                ->orderBy('id')
                ->get();

            $cpKey = "{$assignment->studyGroup?->program_level_id}:{$assignment->subject_id}";
            $cpText = $cpSummaries->get($cpKey)?->learning_outcomes_summary;
            $hasPractical = in_array($assignment->subject?->group_category, ['keterampilan', 'pemberdayaan'], true)
                || $assignment->subject?->code === 'PB-IPA';

            foreach ($students as $idx => $student) {
                if ($student->nis_local === '202603001') {
                    // Rizky Pratama: Capaian sangat baik & tuntas seluruh 17 SKK semester ini
                    $formative = match ($assignment->subject?->code) {
                        'PC-MTK' => 88.0,
                        'PC-BIND' => 86.0,
                        'PC-BING' => 84.0,
                        'PC-EKO' => 87.0,
                        default => 90.0,
                    };
                    $summative = $formative + 1.0;
                    $practical = $hasPractical ? 92.0 : null;
                } elseif ($student->nis_local === '202602002') {
                    // Siti Aisyah (Paket B Fase D8): Capaian baik & tuntas SKK
                    $formative = match ($assignment->subject?->code) {
                        'PB-MTK' => 84.0,
                        'PB-BIND' => 88.0,
                        default => 85.0,
                    };
                    $summative = $formative + 2.0;
                    $practical = $hasPractical ? 87.0 : null;
                } else {
                    $base = 76.0 + (($idx * 3 + $assignment->id) % 15);
                    $formative = min(95.0, $base);
                    $summative = min(96.0, $base + 1.5);
                    $practical = $hasPractical ? min(95.0, $base + 2.0) : null;
                }

                $finalScore = SubjectAssessment::computeFinalScore($formative, $summative, $practical);
                $predicate = SubjectAssessment::determinePredicate($finalScore);
                $kktp = 70.0;
                $isAchieved = $finalScore >= $kktp;

                SubjectAssessment::query()->updateOrCreate(
                    [
                        'teaching_assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'formative_score' => $formative,
                        'summative_score' => $summative,
                        'practical_score' => $practical,
                        'final_score' => $finalScore,
                        'predicate' => $predicate,
                        'minimum_mastery_target' => $kktp,
                        'is_skk_achieved' => $isAchieved,
                        'skk_earned' => $isAchieved ? $assignment->skk_weight : 0,
                        'competency_description' => SubjectAssessment::generateCompetencyDescription(
                            $assignment->subject?->name ?? 'Mata Pelajaran',
                            $predicate,
                            $cpText,
                        ),
                        'is_locked' => $student->nis_local === '202603001',
                        'assessed_by' => $assignment->tutor?->user_id ?? $tutorBudiUser->id,
                        'assessed_at' => now()->subDays(3),
                    ],
                );
            }
        }

        // 4. Seed e-Rapor Semester:
        //    - Rizky Pratama (202603001): Terbit Resmi (RPR-20261-0001, QR: KRS-RPR202610001)
        //    - Siti Aisyah (202602002): Draft (RPR-20261-0002, belum terbit)
        //    - 4 WB lain di RMB-PC-E1: Draft (RPR-20261-0003 .. 0006)
        $rizky = Student::query()->with(['educationProgram', 'currentProgramLevel', 'currentStudyGroup'])->where('nis_local', '202603001')->firstOrFail();
        $siti = Student::query()->with(['educationProgram', 'currentProgramLevel', 'currentStudyGroup'])->where('nis_local', '202602002')->firstOrFail();

        $this->seedSemesterReport(
            student: $rizky,
            semester: $semester,
            reportNumber: 'RPR-20261-0001',
            status: 'terbit',
            homeroomNotes: 'Rizky menunjukkan kedisiplinan belajar malam dan kemandirian pengerjaan modul yang sangat baik. Seluruh 17 SKK semester ini tuntas dengan predikat memuaskan.',
            promotionDecision: 'lanjut_semester',
            publisher: $ketua,
            profile: $profile,
        );

        $this->seedSemesterReport(
            student: $siti,
            semester: $semester,
            reportNumber: 'RPR-20261-0002',
            status: 'draft',
            homeroomNotes: 'Siti Aisyah aktif dalam diskusi tutorial Paket B dan teliti menyusun tugas literasi. Tingkatkan latihan numerasi terapan pada semester genap.',
            promotionDecision: 'lanjut_semester',
            publisher: null,
            profile: $profile,
        );

        $otherPcE1Students = Student::query()
            ->with(['educationProgram', 'currentProgramLevel', 'currentStudyGroup'])
            ->where('current_study_group_id', $groupPcE1->id)
            ->where('status', 'aktif')
            ->where('nis_local', '!=', '202603001')
            ->orderBy('id')
            ->limit(4)
            ->get();

        $seqCounter = 3;
        foreach ($otherPcE1Students as $st) {
            $this->seedSemesterReport(
                student: $st,
                semester: $semester,
                reportNumber: sprintf('RPR-20261-%04d', $seqCounter),
                status: 'draft',
                homeroomNotes: 'Terus tingkatkan kehadiran sesi tutorial dan penyelesaian tugas mandiri secara berkala.',
                promotionDecision: 'lanjut_semester',
                publisher: null,
                profile: $profile,
            );
            $seqCounter++;
        }

        // 5. Seed Nilai UPK bagi 4 Warga Belajar di RMB-PC-F12 (Persiapan UPK)
        $f12Students = Student::query()
            ->where('current_study_group_id', $groupPcF12->id)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();

        $upkSubjectCodes = ['PC-MTK', 'PC-BIND', 'PC-BING'];
        foreach ($f12Students as $sIdx => $student) {
            $examNumber = sprintf('UPK-2026-C%03d', $sIdx + 1);
            foreach ($upkSubjectCodes as $mIdx => $subCode) {
                $subject = $subjects->get($subCode);
                if (! $subject) {
                    continue;
                }

                $written = 78.0 + (($sIdx * 3 + $mIdx * 2) % 14);
                $practical = $subCode === 'PC-BING' ? 84.0 + ($sIdx % 8) : null;
                $finalUpk = UpkExamRecord::computeFinalUpkScore($written, $practical);

                UpkExamRecord::query()->updateOrCreate(
                    [
                        'academic_year_id' => $academicYear->id,
                        'student_id' => $student->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'exam_number' => $examNumber,
                        'written_score' => $written,
                        'practical_score' => $practical,
                        'final_upk_score' => $finalUpk,
                        'is_passed' => $finalUpk >= 70.0,
                        'recorded_by' => $operator->id,
                    ],
                );
            }
        }

        // 6. Seed 1 Catatan Kelulusan & SKL Resmi beserta Transkrip & QR Publik (KRS-SKL20260001) untuk Alumni Paket C
        $paketCProgram = EducationProgram::query()->where('code', 'PAKET_C')->firstOrFail();
        $alumni = Student::query()
            ->where('status', 'lulus')
            ->where('education_program_id', $paketCProgram->id)
            ->orderBy('id')
            ->first();

        if ($alumni) {
            $sklNumber = '421.9/0001/SKL-PKBM/2026';
            $sklQrCode = 'KRS-SKL20260001';

            // Lengkapi nilai UPK historis untuk transkrip PDF alumni ini
            foreach (['PC-MTK' => [84.0, null], 'PC-BIND' => [88.0, null], 'PC-BING' => [82.0, 86.0]] as $subCode => [$w, $p]) {
                if (isset($subjects[$subCode])) {
                    $finalUpk = UpkExamRecord::computeFinalUpkScore($w, $p);
                    UpkExamRecord::query()->updateOrCreate(
                        [
                            'academic_year_id' => $academicYear->id,
                            'student_id' => $alumni->id,
                            'subject_id' => $subjects[$subCode]->id,
                        ],
                        [
                            'exam_number' => 'UPK-2026-A001',
                            'written_score' => $w,
                            'practical_score' => $p,
                            'final_upk_score' => $finalUpk,
                            'is_passed' => true,
                            'recorded_by' => $operator->id,
                        ],
                    );
                }
            }

            $gradRecord = GraduationRecord::query()->updateOrCreate(
                ['skl_number' => $sklNumber],
                [
                    'academic_year_id' => $academicYear->id,
                    'student_id' => $alumni->id,
                    'education_program_id' => $paketCProgram->id,
                    'final_study_group_id' => $groupPcF12->id,
                    'exam_participant_number' => 'UPK-2026-A001',
                    'report_average_score' => 86.40,
                    'upk_average_score' => 85.20,
                    'final_graduation_score' => 85.92,
                    'total_skk_earned' => 126,
                    'skk_target_required' => $paketCProgram->total_skk_target,
                    'decision' => 'lulus',
                    'graduation_date' => '2026-05-12',
                    'plenary_meeting_date' => '2026-05-08',
                    'diploma_serial_number' => $alumni->diploma_serial_number,
                    'diploma_issued_date' => '2026-06-05',
                    'notes' => 'Dinyatakan LULUS pada Rapat Pleno Kelulusan Pendidikan Kesetaraan Paket C.',
                    'decided_by' => $ketua->id,
                ],
            );

            $sklVerification = DocumentVerification::query()->updateOrCreate(
                ['verification_code' => $sklQrCode],
                [
                    'document_type' => 'skl',
                    'verifiable_type' => GraduationRecord::class,
                    'verifiable_id' => $gradRecord->id,
                    'document_number' => $sklNumber,
                    'holder_name' => $alumni->full_name,
                    'holder_identifier_masked' => sprintf('NIS %s • NISN %s', $alumni->nis_local, $alumni->nisn ?: '-'),
                    'summary_json' => [
                        'Program' => $paketCProgram->name,
                        'Keputusan' => 'LULUS Pendidikan Kesetaraan',
                        'Nilai Akhir' => '85.92',
                        'Capaian SKK' => '126 SKK',
                        'Tanggal Kelulusan' => '2026-05-12',
                        'Nomor Seri Ijazah' => $alumni->diploma_serial_number,
                    ],
                    'issued_at' => now()->subDays(10),
                    'signer_name' => $profile?->headmaster_name ?? 'Ketua PKBM',
                    'signer_role' => 'Ketua '.($profile?->short_name ?? 'PKBM Karsa Belajar'),
                    'status' => 'valid',
                    'revoked_reason' => null,
                ],
            );

            $gradRecord->update(['document_verification_id' => $sklVerification->id]);
        }

        // 7. Sinkronisasi counter penomoran agar dokumen baru berikutnya tidak bentrok
        DocumentSequence::query()->updateOrCreate(
            ['sequence_key' => 'RPR-20261'],
            ['last_number' => 50],
        );

        DocumentSequence::query()->updateOrCreate(
            ['sequence_key' => 'SKL-2026'],
            ['last_number' => 10],
        );
    }

    private function seedSemesterReport(
        Student $student,
        Semester $semester,
        string $reportNumber,
        string $status,
        string $homeroomNotes,
        string $promotionDecision,
        ?User $publisher,
        ?InstitutionProfile $profile,
    ): SemesterReport {
        $assignments = TeachingAssignment::query()
            ->where('semester_id', $semester->id)
            ->where('study_group_id', $student->current_study_group_id)
            ->where('is_active', true)
            ->get(['id', 'skk_weight']);

        $assignmentIds = $assignments->pluck('id')->all();
        $totalSkkLoad = (int) $assignments->sum('skk_weight');

        $scores = $assignmentIds !== []
            ? SubjectAssessment::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->where('student_id', $student->id)
                ->get(['final_score', 'skk_earned'])
            : collect();

        $avgScore = $scores->isNotEmpty() ? round((float) $scores->avg('final_score'), 2) : 0.0;
        $skkEarned = (int) $scores->sum('skk_earned');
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

        $report = SemesterReport::query()->updateOrCreate(
            [
                'student_id' => $student->id,
                'semester_id' => $semester->id,
            ],
            [
                'academic_year_id' => $semester->academic_year_id,
                'study_group_id' => $student->current_study_group_id,
                'program_level_id' => $student->current_program_level_id,
                'report_number' => $reportNumber,
                'average_score' => $avgScore,
                'total_skk_load' => $totalSkkLoad,
                'total_skk_earned' => $skkEarned,
                'cumulative_skk_earned' => $cumulativeSkk,
                'present_days' => $attendances->where('status', 'hadir')->count(),
                'excused_days' => $attendances->where('status', 'izin')->count(),
                'sick_days' => $attendances->where('status', 'sakit')->count(),
                'absent_days' => $attendances->where('status', 'alfa')->count(),
                'homeroom_notes' => $homeroomNotes,
                'promotion_decision' => $promotionDecision,
                'status' => $status,
                'issued_date' => $semester->report_date?->toDateString() ?? '2026-12-19',
                'published_by' => $status === 'terbit' ? $publisher?->id : null,
                'published_at' => $status === 'terbit' ? now()->subDays(2) : null,
            ],
        );

        if ($status === 'terbit') {
            $verificationCode = 'KRS-'.str_replace('-', '', $reportNumber);
            $verification = DocumentVerification::query()->updateOrCreate(
                ['verification_code' => $verificationCode],
                [
                    'document_type' => 'rapor',
                    'verifiable_type' => SemesterReport::class,
                    'verifiable_id' => $report->id,
                    'document_number' => $reportNumber,
                    'holder_name' => $student->full_name,
                    'holder_identifier_masked' => sprintf(
                        'NIS %s • %s',
                        $student->nis_local,
                        $student->educationProgram?->name ?? '-',
                    ),
                    'summary_json' => [
                        'Periode' => ($semester->academicYear?->name ?? '').' — '.$semester->name,
                        'Rombel' => $student->currentStudyGroup?->name ?? '-',
                        'Fase' => $student->currentProgramLevel?->name ?? '-',
                        'Rata-Rata Nilai' => number_format($avgScore, 2),
                        'SKK Tuntas Semester' => "{$skkEarned} / {$totalSkkLoad} SKK",
                        'Kumulatif SKK' => "{$cumulativeSkk} SKK",
                    ],
                    'issued_at' => now()->subDays(2),
                    'signer_name' => $profile?->headmaster_name ?? 'Ketua PKBM',
                    'signer_role' => 'Ketua '.($profile?->short_name ?? 'PKBM Karsa Belajar'),
                    'status' => 'valid',
                    'revoked_reason' => null,
                ],
            );

            $report->update(['document_verification_id' => $verification->id]);
        }

        return $report;
    }
}

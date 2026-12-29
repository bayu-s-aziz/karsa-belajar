<?php

use App\Models\AcademicYear;
use App\Models\DocumentVerification;
use App\Models\GraduationRecord;
use App\Models\ProgramLevel;
use App\Models\Student;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\Subject;
use App\Models\UpkExamRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menginput nilai UPK, menjalankan kenaikan fase massal lintas-validasi, serta meluluskan WB dengan SKL PDF, QR publik dan Nomor Seri Ijazah', function (): void {
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $ay = AcademicYear::query()->where('is_active', true)->firstOrFail();

    $groupPcE1 = StudyGroup::query()->where('code', 'RMB-PC-E1')->firstOrFail();
    $groupPcF12 = StudyGroup::query()->where('code', 'RMB-PC-F12')->firstOrFail();
    $groupPbD8 = StudyGroup::query()->where('code', 'RMB-PB-D8')->firstOrFail();
    $levelPcF12 = ProgramLevel::query()->where('code', 'PC-FASE-F12')->firstOrFail();
    $levelPbD8 = ProgramLevel::query()->where('code', 'PB-FASE-D8')->firstOrFail();
    $subjectMtk = Subject::query()->where('code', 'PC-MTK')->firstOrFail();

    // 1. Admin CMS tidak boleh masuk ke /admin/kelulusan-upk
    $this->actingAs($adminCms)->get('/admin/kelulusan-upk')->assertForbidden();

    // 2. Input Nilai UPK oleh Operator Dapodik (60% tulis + 40% praktik & 100% tulis)
    $f12Students = Student::query()
        ->where('current_study_group_id', $groupPcF12->id)
        ->where('status', 'aktif')
        ->orderBy('id')
        ->take(2)
        ->get();

    [$gradCandidate1, $gradCandidate2] = [$f12Students[0], $f12Students[1]];

    // Candidate 1: Tulis 80, Praktik 90 -> 0.6*80 + 0.4*90 = 48 + 36 = 84.00 (Lulus)
    // Candidate 2: Tulis 86, Praktik null -> 86.00 (Lulus)
    $this->actingAs($operator)
        ->post('/admin/kelulusan-upk/nilai-upk', [
            'academic_year_id' => $ay->id,
            'subject_id' => $subjectMtk->id,
            'passing_threshold' => 70,
            'rows' => [
                [
                    'student_id' => $gradCandidate1->id,
                    'exam_number' => 'UPK-2026-TEST01',
                    'written_score' => 80,
                    'practical_score' => 90,
                ],
                [
                    'student_id' => $gradCandidate2->id,
                    'exam_number' => 'UPK-2026-TEST02',
                    'written_score' => 86,
                    'practical_score' => null,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $upk1 = UpkExamRecord::query()
        ->where('academic_year_id', $ay->id)
        ->where('student_id', $gradCandidate1->id)
        ->where('subject_id', $subjectMtk->id)
        ->firstOrFail();

    $upk2 = UpkExamRecord::query()
        ->where('academic_year_id', $ay->id)
        ->where('student_id', $gradCandidate2->id)
        ->where('subject_id', $subjectMtk->id)
        ->firstOrFail();

    expect((float) $upk1->final_upk_score)->toBe(84.0)
        ->and($upk1->is_passed)->toBeTrue()
        ->and((float) $upk2->final_upk_score)->toBe(86.0)
        ->and($upk2->is_passed)->toBeTrue();

    // 3. Kenaikan Fase Massal: tolak lintas program, terima dalam program sama
    $promoCandidates = Student::query()
        ->where('current_study_group_id', $groupPcE1->id)
        ->where('status', 'aktif')
        ->where('nis_local', '!=', '202603001')
        ->orderBy('id')
        ->take(2)
        ->get();

    $promoIds = $promoCandidates->pluck('id')->all();

    // Lintas program (Paket C -> Paket B) harus ditolak validasi
    $this->actingAs($ketua)
        ->post('/admin/kelulusan-upk/kenaikan-fase', [
            'from_study_group_id' => $groupPcE1->id,
            'target_program_level_id' => $levelPbD8->id,
            'to_study_group_id' => $groupPbD8->id,
            'student_ids' => $promoIds,
            'effective_date' => '2026-12-20',
            'reason' => 'Uji tolak lintas program',
        ])
        ->assertSessionHasErrors('to_study_group_id');

    // Kenaikan fase sah Paket C Fase E -> Fase F12
    $this->actingAs($ketua)
        ->post('/admin/kelulusan-upk/kenaikan-fase', [
            'from_study_group_id' => $groupPcE1->id,
            'target_program_level_id' => $levelPcF12->id,
            'to_study_group_id' => $groupPcF12->id,
            'student_ids' => $promoIds,
            'effective_date' => '2026-12-20',
            'reason' => 'Rapat Pleno Kenaikan Fase Paket C',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    foreach ($promoCandidates as $moved) {
        $moved->refresh();
        expect($moved->current_program_level_id)->toBe($levelPcF12->id)
            ->and($moved->current_study_group_id)->toBe($groupPcF12->id);

        expect(StudyGroupEnrollment::query()
            ->where('student_id', $moved->id)
            ->where('study_group_id', $groupPcE1->id)
            ->value('status'))->toBe('naik_fase');

        expect(StudentStatusHistory::query()
            ->where('student_id', $moved->id)
            ->where('to_study_group_id', $groupPcF12->id)
            ->exists())->toBeTrue();
    }

    // 4. Pelulusan Massal + SKL PDF + QR Verifikasi Publik + Nomor Seri Ijazah
    $this->actingAs($ketua)
        ->post('/admin/kelulusan-upk/tetapkan-lulus', [
            'academic_year_id' => $ay->id,
            'student_ids' => [$gradCandidate1->id, $gradCandidate2->id],
            'graduation_date' => '2026-06-15',
            'plenary_meeting_date' => '2026-06-12',
            'notes' => 'Lulus penuh memenuhi seluruh standar SKK & UPK.',
            'diploma_serials' => [
                $gradCandidate1->id => 'DN-02/PC/2026/9001',
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $gradCandidate1->refresh();
    $gradCandidate2->refresh();

    expect($gradCandidate1->status)->toBe('lulus')
        ->and($gradCandidate1->current_study_group_id)->toBeNull()
        ->and($gradCandidate1->diploma_serial_number)->toBe('DN-02/PC/2026/9001')
        ->and($gradCandidate2->status)->toBe('lulus')
        ->and($gradCandidate2->current_study_group_id)->toBeNull();

    $rec1 = GraduationRecord::query()->where('student_id', $gradCandidate1->id)->firstOrFail();
    $rec2 = GraduationRecord::query()->where('student_id', $gradCandidate2->id)->firstOrFail();

    $expectedScore1 = round(((float) $rec1->report_average_score * 0.60) + ((float) $rec1->upk_average_score * 0.40), 2);
    expect((float) $rec1->final_graduation_score)->toBe($expectedScore1)
        ->and($rec1->document_verification_id)->not->toBeNull();

    $sklVerification = DocumentVerification::query()->findOrFail($rec1->document_verification_id);
    expect($sklVerification->document_type)->toBe('skl')
        ->and($sklVerification->status)->toBe('valid');

    // Verifikasi QR publik SKL
    $this->get("/verifikasi/{$sklVerification->verification_code}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('verification.status', 'valid')
            ->where('verification.document_type', 'skl')
            ->where('verification.document_number', $rec1->skl_number));

    // Unduh SKL & Transkrip PDF
    $sklPdf = $this->actingAs($ketua)
        ->get("/admin/kelulusan-upk/skl/{$rec1->id}/pdf")
        ->assertOk();
    expect($sklPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $sklPdf->getContent(), 0, 5))->toBe('%PDF-');

    // Update Nomor Seri Ijazah lulusan kedua & uji tolak duplikasi
    $this->actingAs($operator)
        ->put("/admin/kelulusan-upk/ijazah/{$rec2->id}", [
            'diploma_serial_number' => 'DN-02/PC/2026/9001',
            'diploma_issued_date' => '2026-06-25',
        ])
        ->assertSessionHasErrors('diploma_serial_number');

    $this->actingAs($operator)
        ->put("/admin/kelulusan-upk/ijazah/{$rec2->id}", [
            'diploma_serial_number' => 'DN-02/PC/2026/9002',
            'diploma_issued_date' => '2026-06-25',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $rec2->refresh();
    $gradCandidate2->refresh();
    $ver2 = DocumentVerification::query()->findOrFail($rec2->document_verification_id);

    expect($rec2->diploma_serial_number)->toBe('DN-02/PC/2026/9002')
        ->and($gradCandidate2->diploma_serial_number)->toBe('DN-02/PC/2026/9002')
        ->and($ver2->summary_json['Nomor Seri Ijazah'] ?? null)->toBe('DN-02/PC/2026/9002');
});

<?php

use App\Models\Semester;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menghitung nilai akhir 30/30/40 dan 40/60, predikat, ketuntasan SKK serta deskripsi otomatis tanpa membocorkan NIK WB', function (): void {
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();

    $pcMtk = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PC-E1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PC-MTK'))
        ->firstOrFail();

    // Gradebook page tidak boleh membocorkan NIK mentah WB
    $this->actingAs($tutorBudi)
        ->get("/tutor/penilaian/kelas/{$pcMtk->id}")
        ->assertOk()
        ->assertDontSee('3273010101100001');

    $students = Student::query()
        ->where('current_study_group_id', $pcMtk->study_group_id)
        ->where('status', 'aktif')
        ->orderBy('id')
        ->take(3)
        ->get();

    [$wbWithPractical, $wbWithoutPractical, $wbBelowKktp] = [$students[0], $students[1], $students[2]];

    // WB1: F=80, S=90, P=85 -> 0.3*80 + 0.3*90 + 0.4*85 = 24 + 27 + 34 = 85.00 (Predikat B, Tuntas 4 SKK)
    // WB2: F=90, S=90, P=null -> 0.4*90 + 0.6*90 = 90.00 (Predikat A, Tuntas 4 SKK)
    // WB3: F=60, S=65, P=null -> 0.4*60 + 0.6*65 = 24 + 39 = 63.00 (Predikat D, Belum Tuntas 0 SKK)
    $this->actingAs($tutorBudi)
        ->post("/tutor/penilaian/kelas/{$pcMtk->id}", [
            'kktp' => 70,
            'regenerate_descriptions' => true,
            'lock_scores' => false,
            'rows' => [
                [
                    'student_id' => $wbWithPractical->id,
                    'formative_score' => 80,
                    'summative_score' => 90,
                    'practical_score' => 85,
                    'competency_description' => '',
                ],
                [
                    'student_id' => $wbWithoutPractical->id,
                    'formative_score' => 90,
                    'summative_score' => 90,
                    'practical_score' => null,
                    'competency_description' => '',
                ],
                [
                    'student_id' => $wbBelowKktp->id,
                    'formative_score' => 60,
                    'summative_score' => 65,
                    'practical_score' => null,
                    'competency_description' => '',
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $a1 = SubjectAssessment::query()
        ->where('teaching_assignment_id', $pcMtk->id)
        ->where('student_id', $wbWithPractical->id)
        ->firstOrFail();

    $a2 = SubjectAssessment::query()
        ->where('teaching_assignment_id', $pcMtk->id)
        ->where('student_id', $wbWithoutPractical->id)
        ->firstOrFail();

    $a3 = SubjectAssessment::query()
        ->where('teaching_assignment_id', $pcMtk->id)
        ->where('student_id', $wbBelowKktp->id)
        ->firstOrFail();

    expect((float) $a1->final_score)->toBe(85.0)
        ->and($a1->predicate)->toBe('B')
        ->and($a1->is_skk_achieved)->toBeTrue()
        ->and($a1->skk_earned)->toBe($pcMtk->skk_weight)
        ->and($a1->competency_description)->toContain('penguasaan baik')
        ->and((float) $a2->final_score)->toBe(90.0)
        ->and($a2->predicate)->toBe('A')
        ->and($a2->is_skk_achieved)->toBeTrue()
        ->and($a2->skk_earned)->toBe($pcMtk->skk_weight)
        ->and((float) $a3->final_score)->toBe(63.0)
        ->and($a3->predicate)->toBe('D')
        ->and($a3->is_skk_achieved)->toBeFalse()
        ->and($a3->skk_earned)->toBe(0);
});

it('mencegah IDOR tutor terhadap buku nilai mapel tutor lain dan rombel yang bukan perwaliannya', function (): void {
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();

    // PC-BIND diampu oleh Siti Nurhaliza, bukan tutor.budi
    $otherAssignment = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PC-E1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PC-BIND'))
        ->firstOrFail();

    $studentPc = Student::query()
        ->where('current_study_group_id', $otherAssignment->study_group_id)
        ->where('status', 'aktif')
        ->firstOrFail();

    $this->actingAs($tutorBudi)
        ->get("/tutor/penilaian/kelas/{$otherAssignment->id}")
        ->assertForbidden();

    $this->actingAs($tutorBudi)
        ->post("/tutor/penilaian/kelas/{$otherAssignment->id}", [
            'kktp' => 70,
            'rows' => [
                [
                    'student_id' => $studentPc->id,
                    'formative_score' => 95,
                    'summative_score' => 95,
                ],
            ],
        ])
        ->assertForbidden();

    // RMB-PB-D8 bukan perwalian tutor.budi
    $otherGroup = StudyGroup::query()->where('code', 'RMB-PB-D8')->firstOrFail();
    $studentPb = Student::query()
        ->where('current_study_group_id', $otherGroup->id)
        ->where('status', 'aktif')
        ->firstOrFail();

    $this->actingAs($tutorBudi)
        ->post("/tutor/penilaian/wali-rombel/{$otherGroup->id}", [
            'semester_id' => $semester->id,
            'rows' => [
                [
                    'student_id' => $studentPb->id,
                    'homeroom_notes' => 'Percobaan tidak sah',
                    'promotion_decision' => 'lanjut_semester',
                ],
            ],
        ])
        ->assertForbidden();

    // Rombel perwalian sah (RMB-PC-E1) dapat diisi catatan oleh tutor.budi dan diunduh pratinjau PDF
    $ownGroup = StudyGroup::query()->where('code', 'RMB-PC-E1')->firstOrFail();
    $draftStudent = Student::query()
        ->where('current_study_group_id', $ownGroup->id)
        ->where('nis_local', '!=', '202603001')
        ->where('status', 'aktif')
        ->firstOrFail();

    $this->actingAs($tutorBudi)
        ->post("/tutor/penilaian/wali-rombel/{$ownGroup->id}", [
            'semester_id' => $semester->id,
            'rows' => [
                [
                    'student_id' => $draftStudent->id,
                    'homeroom_notes' => 'Perkembangan belajar sangat positif sepanjang semester ini.',
                    'promotion_decision' => 'naik_fase',
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $updatedReport = SemesterReport::query()
        ->where('student_id', $draftStudent->id)
        ->where('semester_id', $semester->id)
        ->firstOrFail();

    expect($updatedReport->homeroom_notes)->toBe('Perkembangan belajar sangat positif sepanjang semester ini.')
        ->and($updatedReport->promotion_decision)->toBe('naik_fase');

    $pdfResponse = $this->actingAs($tutorBudi)
        ->get("/tutor/penilaian/rapor/{$updatedReport->id}/pdf")
        ->assertOk();

    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $pdfResponse->getContent(), 0, 5))->toBe('%PDF-');
});

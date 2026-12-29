<?php

use App\Models\CurriculumSkkAllocation;
use App\Models\EducationProgram;
use App\Models\Facility;
use App\Models\ProgramLevel;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('mengaktifkan semester secara atomik dan memetakan SKK Kurikulum Merdeka per fase', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $semesterGenap = Semester::query()->where('term_number', 2)->firstOrFail();
    $semesterGanjil = Semester::query()->where('term_number', 1)->firstOrFail();

    // Aktivasi Semester Genap otomatis menonaktifkan Semester Ganjil
    $this->actingAs($operator)
        ->post("/admin/akademik/semester/{$semesterGenap->id}/aktifkan")
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($semesterGenap->fresh()->is_active)->toBeTrue()
        ->and($semesterGanjil->fresh()->is_active)->toBeFalse();

    // Kembalikan Semester Ganjil aktif
    $this->actingAs($operator)
        ->post("/admin/akademik/semester/{$semesterGanjil->id}/aktifkan")
        ->assertRedirect();

    expect($semesterGanjil->fresh()->is_active)->toBeTrue();

    // Tambah mapel baru dan petakan SKK pada Fase E Paket C
    $paketC = EducationProgram::query()->where('code', 'PAKET_C')->firstOrFail();
    $faseE = ProgramLevel::query()->where('code', 'PC-FASE-E')->firstOrFail();

    $this->actingAs($operator)
        ->post('/admin/akademik/mata-pelajaran', [
            'education_program_id' => $paketC->id,
            'code' => 'PC-SOS',
            'name' => 'Sosiologi Masyarakat',
            'group_category' => 'umum',
            'default_skk_weight' => 3,
            'is_active' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $sosSubject = Subject::query()->where('code', 'PC-SOS')->firstOrFail();

    $this->actingAs($operator)
        ->post('/admin/akademik/alokasi-skk', [
            'program_level_id' => $faseE->id,
            'subject_id' => $sosSubject->id,
            'skk_target' => 3,
            'recommended_face_to_face_hours' => 1.0,
            'recommended_tutorial_hours' => 1.0,
            'recommended_independent_hours' => 1.0,
            'learning_outcomes_summary' => 'Memahami interaksi sosial dan perubahan masyarakat perkotaan.',
            'is_mandatory' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(
        CurriculumSkkAllocation::query()
            ->where('program_level_id', $faseE->id)
            ->where('subject_id', $sosSubject->id)
            ->first()?->skk_target,
    )->toBe(3);

    $this->actingAs($operator)
        ->get("/admin/akademik/kurikulum?program_id={$paketC->id}&program_level_id={$faseE->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Academic/Curriculum')
            ->where('skkSummary.mapped_total', 20));
});

it('menolak bentrok jadwal Tutor, Rombel, dan Ruang Belajar pada penjadwalan 3 modus', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();

    // Seeded: RMB-PC-E1:PC-MTK (tutor.budi) sudah terjadwal Hari Selasa (2) 18:30-20:30 di ruang belajar 1
    $pbMtk = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PB-D8'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PB-MTK'))
        ->firstOrFail();

    $pcBind = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PC-E1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PC-BIND'))
        ->firstOrFail();

    $paBind = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PA-C1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PA-BIND'))
        ->firstOrFail();

    $room1 = Facility::query()->where('category', 'ruang_belajar')->orderBy('id')->firstOrFail();

    // 1. Bentrok Tutor yang sama (tutor.budi) di Selasa 19:00-20:00
    $this->actingAs($operator)
        ->post('/admin/akademik/jadwal', [
            'teaching_assignment_id' => $pbMtk->id,
            'day_of_week' => 2,
            'starts_time' => '19:00',
            'ends_time' => '20:00',
            'learning_mode' => 'tutorial',
        ])
        ->assertSessionHasErrors('starts_time');

    // 2. Bentrok Rombel yang sama (RMB-PC-E1) di Selasa 19:00-20:00
    $this->actingAs($operator)
        ->post('/admin/akademik/jadwal', [
            'teaching_assignment_id' => $pcBind->id,
            'day_of_week' => 2,
            'starts_time' => '19:00',
            'ends_time' => '20:00',
            'learning_mode' => 'tutorial',
        ])
        ->assertSessionHasErrors('teaching_assignment_id');

    // 3. Bentrok Ruang Belajar yang sama (room1) di Selasa 19:00-20:00 (berbeda Tutor & Rombel)
    $this->actingAs($operator)
        ->post('/admin/akademik/jadwal', [
            'teaching_assignment_id' => $paBind->id,
            'facility_id' => $room1->id,
            'day_of_week' => 2,
            'starts_time' => '19:00',
            'ends_time' => '20:00',
            'learning_mode' => 'tatap_muka',
        ])
        ->assertSessionHasErrors('facility_id');

    // 4. Slot bebas bentrok (Kamis 14:00-15:30, modus mandiri/tutorial) berhasil disimpan
    $this->actingAs($operator)
        ->post('/admin/akademik/jadwal', [
            'teaching_assignment_id' => $paBind->id,
            'facility_id' => $room1->id,
            'day_of_week' => 4,
            'starts_time' => '14:00',
            'ends_time' => '15:30',
            'learning_mode' => 'tatap_muka',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

it('memblokir admin CMS dari seluruh modul operasional akademik Fase 3', function (): void {
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();

    $this->actingAs($adminCms)->get('/admin/akademik/periode')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/akademik/kurikulum')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/akademik/jadwal')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/akademik/presensi-jurnal')->assertForbidden();
});

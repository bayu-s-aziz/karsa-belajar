<?php

use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\Semester;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\Tutor;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('mengelola rombel, mencegah penghapusan rombel yang memiliki WB aktif, dan memblokir peran tanpa izin', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $ay = AcademicYear::query()->where('is_active', true)->firstOrFail();
    $program = EducationProgram::query()->where('code', 'PAKET_C')->firstOrFail();
    $level = $program->levels()->firstOrFail();
    $tutor = Tutor::query()->where('employee_number', 'TTR-2019-001')->firstOrFail();

    $this->actingAs($adminCms)->get('/admin/rombel')->assertForbidden();

    // Buat rombel baru
    $this->actingAs($operator)
        ->post('/admin/rombel', [
            'academic_year_id' => $ay->id,
            'education_program_id' => $program->id,
            'program_level_id' => $level->id,
            'homeroom_tutor_id' => $tutor->id,
            'code' => 'RMB-PC-E2',
            'name' => 'Paket C — Fase E Kelas Pagi',
            'default_learning_mode' => 'tatap_muka',
            'capacity' => 28,
            'is_active' => true,
        ])
        ->assertRedirect();

    $created = StudyGroup::query()->where('code', 'RMB-PC-E2')->firstOrFail();
    expect($created->homeroom_tutor_id)->toBe($tutor->id);

    // Rombel dengan WB aktif tidak boleh dihapus
    $occupied = StudyGroup::query()->where('code', 'RMB-PC-E1')->firstOrFail();
    $this->actingAs($operator)
        ->delete("/admin/rombel/{$occupied->id}")
        ->assertRedirect()
        ->assertSessionHas('error');
    expect(StudyGroup::query()->find($occupied->id))->not->toBeNull();

    // Rombel kosong dapat dihapus bersih
    $this->actingAs($operator)
        ->delete("/admin/rombel/{$created->id}")
        ->assertRedirect()
        ->assertSessionHas('success');
    expect(StudyGroup::query()->find($created->id))->toBeNull();
});

it('menghitung rekap jam mengajar dan menjaga kerahasiaan tarif honorarium serta NIK tutor antar-role', function (): void {
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $tutorBudi = Tutor::query()->where('employee_number', 'TTR-2019-001')->firstOrFail();

    // Ketua melihat jam mengajar (8 jam/mgg) & estimasi honorarium (8 * 4 * 85000 = 2720000.00)
    $this->actingAs($ketua)
        ->get("/admin/tutor/{$tutorBudi->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Tutors/Show')
            ->where('tutor.active_weekly_hours', 8)
            ->where('tutor.estimated_monthly_honorarium', '2720000.00')
            ->where('canViewSensitive', true));

    // Staf TU tidak dapat melihat tarif honorarium maupun NIK mentah tutor
    $this->actingAs($stafTu)
        ->get("/admin/tutor/{$tutorBudi->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tutor.honorarium_rate_per_hour', null)
            ->where('tutor.estimated_monthly_honorarium', null)
            ->where('canViewSensitive', false));
});

it('menegakkan keunikan penugasan mengajar per semester, rombel, dan mata pelajaran', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $tutor = Tutor::query()->where('employee_number', 'TTR-2021-004')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();
    $group = StudyGroup::query()->where('code', 'RMB-PC-E1')->firstOrFail();
    $alreadyAssignedSubject = Subject::query()->where('code', 'PC-MTK')->firstOrFail();
    $availableSubject = Subject::query()->where('code', 'PB-BING')->firstOrFail();
    $groupPb = StudyGroup::query()->where('code', 'RMB-PB-D8')->firstOrFail();

    // Duplikat mapel pada rombel + semester yang sama ditolak
    $this->actingAs($operator)
        ->post("/admin/tutor/{$tutor->id}/penugasan", [
            'semester_id' => $semester->id,
            'study_group_id' => $group->id,
            'subject_id' => $alreadyAssignedSubject->id,
            'skk_weight' => 4,
            'planned_weekly_hours' => 2,
            'learning_mode' => 'tutorial',
        ])
        ->assertSessionHasErrors('subject_id');

    // Penugasan unik berhasil disimpan
    $this->actingAs($operator)
        ->post("/admin/tutor/{$tutor->id}/penugasan", [
            'semester_id' => $semester->id,
            'study_group_id' => $groupPb->id,
            'subject_id' => $availableSubject->id,
            'skk_weight' => 3,
            'planned_weekly_hours' => 2.5,
            'learning_mode' => 'tutorial',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Aktivasi akun portal Tutor tanpa melanggar strict mass-assignment
    $this->actingAs($operator)
        ->post("/admin/tutor/{$tutor->id}/akun-portal")
        ->assertRedirect()
        ->assertSessionHas('success');

    $tutor->refresh();
    expect($tutor->user)->not->toBeNull()
        ->and($tutor->user->email_verified_at)->not->toBeNull();
});

it('menampilkan rombel wali, penugasan, dan daftar WB tanpa membocorkan NIK pada portal /tutor dan menampilkan rombel di /belajar', function (): void {
    $tutorUser = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $wbUser = User::query()->where('username', '202603001')->firstOrFail();

    $tutorResponse = $this->actingAs($tutorUser)
        ->get('/tutor')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tutor/Dashboard')
            ->where('totalWeeklyHours', 8)
            ->has('homeroomStudyGroups', 1)
            ->has('teachingAssignments', 3)
            ->where('homeroomStudyGroups.0.code', 'RMB-PC-E1'));

    // Pastikan NIK mentah Warga Belajar tidak bocor ke portal tutor
    $tutorResponse->assertDontSee('3273010101100001');

    // Portal /belajar menampilkan rombel & wali rombel aktif
    $this->actingAs($wbUser)
        ->get('/belajar')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('belajar/Dashboard')
            ->where('students.0.study_group_name', 'Paket C — Fase E Kelas Malam & Akhir Pekan')
            ->where('students.0.homeroom_tutor_name', 'Budi Santoso, S.Pd.'));
});

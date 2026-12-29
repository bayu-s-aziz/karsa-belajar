<?php

use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menjaga privasi NIK Buku Induk antara Operator Dapodik vs Staf TU dan Bendahara', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $student = Student::query()->where('nis_local', '202603001')->firstOrFail();

    // Operator melihat NIK penuh
    $this->actingAs($operator)
        ->get("/admin/warga-belajar/{$student->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Students/Show')
            ->where('student.nik', $student->nik)
            ->where('canViewSensitiveNik', true));

    // Staf TU & Bendahara hanya menerima NIK tersamarkan dan tidak mendapat daftar dokumen privat
    foreach ([$stafTu, $bendahara] as $limitedUser) {
        $this->actingAs($limitedUser)
            ->get("/admin/warga-belajar/{$student->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('student.nik', Student::maskIdentifier($student->nik))
                ->where('canViewSensitiveNik', false)
                ->where('student.documents', []));
    }

    // Admin CMS diblokir total (403)
    $this->actingAs($adminCms)->get('/admin/warga-belajar')->assertForbidden();
    $this->actingAs($adminCms)->get("/admin/warga-belajar/{$student->id}")->assertForbidden();
});

it('mencatat mutasi status dan perpindahan rombel secara transaksional serta menonaktifkan portal saat mutasi keluar', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $student = Student::query()->with('user')->where('nis_local', '202603001')->firstOrFail();
    $targetGroup = StudyGroup::query()->where('code', 'RMB-PC-F12')->firstOrFail();

    // Pindah Rombel tetap aktif
    $this->actingAs($operator)
        ->post("/admin/warga-belajar/{$student->id}/mutasi", [
            'new_status' => 'aktif',
            'to_study_group_id' => $targetGroup->id,
            'effective_date' => '2026-08-10',
            'reference_number' => 'SK-RMB/001/2026',
            'reason' => 'Pindah ke rombel persiapan UPK sesuai hasil asesmen diagnostik.',
        ])
        ->assertRedirect();

    $student->refresh();
    expect($student->current_study_group_id)->toBe($targetGroup->id)
        ->and($student->status)->toBe('aktif')
        ->and($student->user->fresh()->is_active)->toBeTrue();

    // Mutasi keluar otomatis menonaktifkan akun portal WB
    $this->actingAs($operator)
        ->post("/admin/warga-belajar/{$student->id}/mutasi", [
            'new_status' => 'mutasi_keluar',
            'to_study_group_id' => null,
            'effective_date' => '2026-09-01',
            'reason' => 'Pindah domisili keluar kota mengikuti orang tua.',
        ])
        ->assertRedirect();

    $student->refresh();
    expect($student->status)->toBe('mutasi_keluar')
        ->and($student->current_study_group_id)->toBeNull()
        ->and($student->user->fresh()->is_active)->toBeFalse()
        ->and($student->statusHistories()->count())->toBeGreaterThanOrEqual(3);
});

it('mencegah IDOR saat mengakses Temporary Signed URL dokumen privat milik Warga Belajar lain', function (): void {
    $privateService = app(PrivateDocumentService::class);
    $rizky = Student::query()->with(['documents', 'user'])->where('nis_local', '202603001')->firstOrFail();
    $doc = $rizky->documents->firstOrFail();
    $signedUrl = $privateService->temporarySignedUrl($doc, 10);

    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $tutor = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $otherGuardian = User::query()->where('username', 'wali.rahmat')->firstOrFail();

    // Pemilik dokumen sendiri & Operator diizinkan (200 + private cache-control)
    $this->actingAs($rizky->user)->get($signedUrl)->assertOk();
    $opResponse = $this->actingAs($operator)->get($signedUrl)->assertOk();
    expect((string) $opResponse->headers->get('Cache-Control'))->toContain('private');

    // Pihak lain (Admin CMS, Tutor, Wali WB lain) wajib 403 Forbidden
    $this->actingAs($adminCms)->get($signedUrl)->assertForbidden();
    $this->actingAs($tutor)->get($signedUrl)->assertForbidden();
    $this->actingAs($otherGuardian)->get($signedUrl)->assertForbidden();
});

it('menambah Warga Belajar manual ke Buku Induk dengan penerbitan NIS Lokal unik', function (): void {
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $program = EducationProgram::query()->where('code', 'PAKET_B')->firstOrFail();
    $level = $program->levels()->firstOrFail();
    $academicYear = AcademicYear::query()->where('is_active', true)->firstOrFail();

    $this->actingAs($operator)
        ->post('/admin/warga-belajar', [
            'full_name' => 'Dina Marlina',
            'nik' => '3273884405090077',
            'kk_number' => '3273880101010077',
            'gender' => 'P',
            'birth_place' => 'Bandung',
            'birth_date' => '2009-05-04',
            'religion' => 'Islam',
            'marital_status' => 'belum_kawin',
            'address' => 'Jl. Antapani Tengah No. 22',
            'city' => 'Kota Bandung',
            'province' => 'Jawa Barat',
            'education_program_id' => $program->id,
            'current_program_level_id' => $level->id,
            'enrolled_academic_year_id' => $academicYear->id,
            'entry_date' => '2026-07-20',
            'entry_type' => 'baru',
            'preferred_learning_mode' => 'tatap_muka',
        ])
        ->assertRedirect();

    $created = Student::query()->where('nik', '3273884405090077')->firstOrFail();
    expect($created->nis_local)->not->toBeEmpty()
        ->and($created->status)->toBe('aktif')
        ->and($created->dapodik_sync_status)->toBe('lengkap');

    // Aktifkan akun portal WB tanpa melanggar strict mass-assignment
    $this->actingAs($operator)
        ->post("/admin/warga-belajar/{$created->id}/akun-portal")
        ->assertRedirect()
        ->assertSessionHas('success');

    $created->refresh();
    expect($created->user)->not->toBeNull()
        ->and($created->user->username)->toBe($created->nis_local)
        ->and($created->user->email_verified_at)->not->toBeNull();
});

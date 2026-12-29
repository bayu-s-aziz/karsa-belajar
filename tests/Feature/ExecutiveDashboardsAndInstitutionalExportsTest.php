<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menyajikan analitik nyata pada 3 dashboard portal serta menegakkan isolasi finansial & ekspor Dapodik/UPK/BAN-PDM', function (): void {
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $wbRizky = User::query()->where('username', '202603001')->firstOrFail();

    // 1. Dashboard Admin Eksekutif untuk Ketua PKBM memuat analitik penuh lintas modul
    $this->actingAs($ketua)
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Dashboard')
            ->has('attendanceByMode', 3)
            ->where('dapodikReadiness.total', fn (int $v): bool => $v > 0)
            ->where('eraporProgress.published_count', fn (int $v): bool => $v >= 1)
            ->where('bopComparison.total_allocated', fn ($v): bool => (float) $v > 0)
            ->where('financeSummary.cash_total', fn ($v): bool => (float) $v > 0)
            ->where('tracerSummary.total_tracked', fn (int $v): bool => $v >= 1));

    // 2. Dashboard Admin untuk Admin CMS menyembunyikan data keuangan & BOP (strict RBAC data hygiene)
    $this->actingAs($adminCms)
        ->get('/admin')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Dashboard')
            ->where('bopComparison', null)
            ->where('financeSummary', null)
            ->where('pendingQueues.payment_verifications', null));

    // 3. Dashboard Tutor Budi memuat progres penilaian SKK dan Surat Tugas Resmi PDF
    $this->actingAs($tutorBudi)
        ->get('/tutor')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tutor/Dashboard')
            ->has('gradingProgress')
            ->has('assignmentLetters', 1));

    // 4. Dashboard Warga Belajar Rizky memuat progres SKK kumulatif, status tagihan, dan modul terbaru
    $this->actingAs($wbRizky)
        ->get('/belajar')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('belajar/Dashboard')
            ->has('students', 1)
            ->where('students.0.total_skk_target', fn (int $v): bool => $v > 0)
            ->has('recentModules'));

    // 5. Pusat Ekspor: Admin CMS diblokir total
    $this->actingAs($adminCms)->get('/admin/ekspor')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/ekspor/dapodik-excel')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/ekspor/akreditasi-banpdm-pdf')->assertForbidden();

    // 6. Bendahara & Staf TU boleh melihat Pusat Ekspor dan mengunduh UPK/BAN-PDM, tetapi DILARANG mengunduh Dapodik (PII NIK/NUPTK)
    $this->actingAs($bendahara)
        ->get('/admin/ekspor')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Exports/Index')
            ->where('canExportDapodik', false)
            ->where('downloadUrls.dapodik_excel', null));

    $this->actingAs($bendahara)->get('/admin/ekspor/dapodik-excel')->assertForbidden();
    $this->actingAs($bendahara)->get('/admin/ekspor/dapodik-csv')->assertForbidden();
    $this->actingAs($stafTu)->get('/admin/ekspor/dapodik-excel')->assertForbidden();

    // 7. Operator Dapodik & Ketua PKBM dapat mengunduh paket Dapodik (.xlsx & .csv), UPK (.xlsx & .pdf), dan BAN-PDM (.xlsx & .pdf)
    $dapodikXlsx = $this->actingAs($operator)->get('/admin/ekspor/dapodik-excel')->assertOk();
    expect($dapodikXlsx->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $dapodikXlsxFile = $dapodikXlsx->getFile();
    expect(substr((string) file_get_contents($dapodikXlsxFile->getPathname()), 0, 2))->toBe('PK');

    $dapodikCsv = $this->actingAs($operator)->get('/admin/ekspor/dapodik-csv')->assertOk();
    expect($dapodikCsv->headers->get('content-type'))->toContain('text/csv');
    $csvContent = (string) file_get_contents($dapodikCsv->getFile()->getPathname());
    expect($csvContent)->toContain('NIS_LOKAL')->toContain('202603001');

    $upkXlsx = $this->actingAs($ketua)->get('/admin/ekspor/peserta-upk-excel')->assertOk();
    expect(substr((string) file_get_contents($upkXlsx->getFile()->getPathname()), 0, 2))->toBe('PK');

    $upkPdf = $this->actingAs($ketua)->get('/admin/ekspor/peserta-upk-pdf')->assertOk();
    expect($upkPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $upkPdf->getContent(), 0, 5))->toBe('%PDF-');

    $banPdmXlsx = $this->actingAs($bendahara)->get('/admin/ekspor/akreditasi-banpdm-excel')->assertOk();
    expect(substr((string) file_get_contents($banPdmXlsx->getFile()->getPathname()), 0, 2))->toBe('PK');

    $banPdmPdf = $this->actingAs($ketua)->get('/admin/ekspor/akreditasi-banpdm-pdf')->assertOk();
    expect($banPdmPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $banPdmPdf->getContent(), 0, 5))->toBe('%PDF-');
});

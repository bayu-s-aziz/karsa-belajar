<?php

use App\Models\DocumentVerification;
use App\Models\SemesterReport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menegakkan isolasi RBAC dan anti-IDOR e-Rapor serta menguji alur terbit, PDF, QR publik, dan pencabutan', function (): void {
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $wbRizky = User::query()->where('username', '202603001')->firstOrFail();
    $waliRahmat = User::query()->where('username', 'wali.rahmat')->firstOrFail();

    $rizkyReport = SemesterReport::query()->where('report_number', 'RPR-20261-0001')->firstOrFail();
    $sitiReport = SemesterReport::query()->where('report_number', 'RPR-20261-0002')->firstOrFail();

    // 1. Admin CMS diblokir total dari /admin/penilaian-rapor & /admin/kelulusan-upk
    $this->actingAs($adminCms)->get('/admin/penilaian-rapor')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/kelulusan-upk')->assertForbidden();

    // 2. Bendahara & Staf TU dapat membaca daftar e-Rapor (erapor.view) tetapi dilarang menerbitkan atau mengelola UPK/kelulusan
    $this->actingAs($bendahara)->get('/admin/penilaian-rapor')->assertOk();
    $this->actingAs($bendahara)->get('/admin/kelulusan-upk')->assertForbidden();
    $this->actingAs($bendahara)
        ->post("/admin/penilaian-rapor/{$sitiReport->id}/terbitkan", [])
        ->assertForbidden();

    $this->actingAs($stafTu)->get('/admin/penilaian-rapor')->assertOk();
    $this->actingAs($stafTu)
        ->post("/admin/penilaian-rapor/{$sitiReport->id}/terbitkan", [])
        ->assertForbidden();

    // 3. Wali Rahmat tidak melihat e-Rapor draft Siti Aisyah dan dilarang unduh PDF draft atau PDF milik Rizky (anti-IDOR)
    $this->actingAs($waliRahmat)
        ->get('/belajar/nilai-rapor')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('belajar/GradesAndReports')
            ->has('publishedReports', 0));

    $this->actingAs($waliRahmat)
        ->get("/belajar/rapor/{$sitiReport->id}/pdf")
        ->assertForbidden();

    $this->actingAs($waliRahmat)
        ->get("/belajar/rapor/{$rizkyReport->id}/pdf")
        ->assertForbidden();

    // 4. Rizky Pratama dapat melihat dan mengunduh e-Rapor resminya sendiri
    $rizkyPdf = $this->actingAs($wbRizky)
        ->get("/belajar/rapor/{$rizkyReport->id}/pdf")
        ->assertOk();
    expect($rizkyPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $rizkyPdf->getContent(), 0, 5))->toBe('%PDF-');

    // 5. Ketua PKBM menerbitkan e-Rapor Siti Aisyah -> QR publik valid & wali bisa unduh PDF
    $this->actingAs($ketua)
        ->post("/admin/penilaian-rapor/{$sitiReport->id}/terbitkan", [
            'promotion_decision' => 'naik_fase',
            'homeroom_notes' => 'Disahkan resmi oleh Ketua PKBM.',
            'issued_date' => '2026-12-19',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $sitiReport->refresh();
    expect($sitiReport->status)->toBe('terbit')
        ->and($sitiReport->document_verification_id)->not->toBeNull();

    $verification = DocumentVerification::query()->findOrFail($sitiReport->document_verification_id);
    expect($verification->verification_code)->toBe('KRS-RPR202610002')
        ->and($verification->status)->toBe('valid')
        ->and($verification->document_type)->toBe('rapor');

    // Verifikasi QR publik tanpa login
    $this->get("/verifikasi/{$verification->verification_code}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('verification.status', 'valid')
            ->where('verification.document_number', 'RPR-20261-0002')
            ->where('verification.scan_count', 1));

    // Kini Wali Rahmat melihat e-Rapor terbit dan dapat mengunduh PDF-nya
    $this->actingAs($waliRahmat)
        ->get('/belajar/nilai-rapor')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('belajar/GradesAndReports')
            ->has('publishedReports', 1)
            ->where('publishedReports.0.report_number', 'RPR-20261-0002'));

    $sitiPdf = $this->actingAs($waliRahmat)
        ->get("/belajar/rapor/{$sitiReport->id}/pdf")
        ->assertOk();
    expect($sitiPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $sitiPdf->getContent(), 0, 5))->toBe('%PDF-');

    // 6. Pencabutan e-Rapor langsung membatalkan QR publik dan menutup akses PDF portal belajar
    $this->actingAs($ketua)
        ->post("/admin/penilaian-rapor/{$sitiReport->id}/cabut", [
            'revoked_reason' => 'Revisi nilai praktik mata pelajaran IPA sesuai berita acara.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->get("/verifikasi/{$verification->verification_code}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('verification.status', 'dicabut')
            ->where('verification.revoked_reason', 'Revisi nilai praktik mata pelajaran IPA sesuai berita acara.'));

    $this->actingAs($waliRahmat)
        ->get("/belajar/rapor/{$sitiReport->id}/pdf")
        ->assertForbidden();
});

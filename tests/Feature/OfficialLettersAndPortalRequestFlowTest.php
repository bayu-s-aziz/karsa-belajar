<?php

use App\Models\DocumentVerification;
use App\Models\LetterRequest;
use App\Models\OfficialLetter;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menegakkan RBAC persuratan, anti-IDOR unduh PDF lintas peran, pengajuan mandiri WB hingga pencabutan QR', function (): void {
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $wbRizky = User::query()->where('username', '202603001')->firstOrFail();
    $waliRahmat = User::query()->where('username', 'wali.rahmat')->firstOrFail();

    $rizky = Student::query()->where('nis_local', '202603001')->firstOrFail();
    $siti = Student::query()->where('nis_local', '202602002')->firstOrFail();

    $rizkyLetter = OfficialLetter::query()->where('recipient_student_id', $rizky->id)->firstOrFail();
    $sitiLetter = OfficialLetter::query()->where('recipient_student_id', $siti->id)->firstOrFail();
    $tutorLetter = OfficialLetter::query()->where('letter_type', 'tugas_tutor')->firstOrFail();

    // 1. RBAC: Admin CMS & Bendahara dilarang mengakses modul persuratan; Staf TU diizinkan
    $this->actingAs($adminCms)->get('/admin/persuratan')->assertForbidden();
    $this->actingAs($bendahara)->get('/admin/persuratan')->assertForbidden();
    $this->actingAs($stafTu)
        ->get('/admin/persuratan')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Letters/Index')
            ->where('canManage', true));

    // 2. Verifikasi publik QR KRS-SRT20260001 sah
    $this->get('/verifikasi/KRS-SRT20260001')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('verification.verification_code', 'KRS-SRT20260001')
            ->where('verification.status', 'valid')
            ->where('verification.document_type', 'surat_resmi'));

    // 3. Anti-IDOR PDF untuk Warga Belajar, Wali, dan Tutor
    $rizkyPdf = $this->actingAs($wbRizky)
        ->get("/belajar/persuratan/{$rizkyLetter->id}/pdf")
        ->assertOk();
    expect($rizkyPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $rizkyPdf->getContent(), 0, 5))->toBe('%PDF-');

    $this->actingAs($wbRizky)->get("/belajar/persuratan/{$sitiLetter->id}/pdf")->assertForbidden();
    $this->actingAs($wbRizky)->get("/belajar/persuratan/{$tutorLetter->id}/pdf")->assertForbidden();

    $this->actingAs($waliRahmat)->get("/belajar/persuratan/{$sitiLetter->id}/pdf")->assertOk();
    $this->actingAs($waliRahmat)->get("/belajar/persuratan/{$rizkyLetter->id}/pdf")->assertForbidden();

    $tutorPdf = $this->actingAs($tutorBudi)
        ->get("/tutor/surat-tugas/{$tutorLetter->id}/pdf")
        ->assertOk();
    expect($tutorPdf->headers->get('content-type'))->toContain('application/pdf');
    $this->actingAs($tutorBudi)->get("/tutor/surat-tugas/{$rizkyLetter->id}/pdf")->assertForbidden();

    // 4. Anti-IDOR pengajuan surat di /belajar: Wali Rahmat tidak boleh mengajukan atas nama Rizky
    $this->actingAs($waliRahmat)
        ->post('/belajar/persuratan/pengajuan', [
            'student_id' => $rizky->id,
            'letter_type' => 'aktif_belajar',
            'purpose' => 'Percobaan lintas kepemilikan WB',
        ])
        ->assertForbidden();

    // 5. Pengajuan surat mandiri oleh Rizky -> disetujui Staf TU -> surat otomatis terbit -> PDF bisa diunduh
    $this->actingAs($wbRizky)
        ->post('/belajar/persuratan/pengajuan', [
            'student_id' => $rizky->id,
            'letter_type' => 'aktif_belajar',
            'purpose' => 'Lampiran pendaftaran kursus bahasa Inggris lembaga mitra',
            'destination_institution' => 'LPK Bahasa Nusantara',
        ])
        ->assertRedirect();

    $newRequest = LetterRequest::query()
        ->where('student_id', $rizky->id)
        ->where('status', 'diajukan')
        ->latest('id')
        ->firstOrFail();

    $this->actingAs($stafTu)
        ->post("/admin/persuratan/pengajuan/{$newRequest->id}/proses", [
            'decision' => 'disetujui',
            'review_notes' => 'Disetujui sesuai data aktif semester berjalan.',
        ])
        ->assertRedirect();

    $newRequest->refresh();
    expect($newRequest->status)->toBe('disetujui')
        ->and($newRequest->official_letter_id)->not->toBeNull();

    $issuedLetter = OfficialLetter::query()->with('verification')->findOrFail($newRequest->official_letter_id);
    $issuedQrCode = $issuedLetter->verification?->verification_code;
    expect($issuedQrCode)->not->toBeNull();

    $this->actingAs($wbRizky)
        ->get("/belajar/persuratan/{$issuedLetter->id}/pdf")
        ->assertOk();

    // 6. Pencabutan surat resmi -> verifikasi QR publik berubah menjadi Dicabut & unduhan portal WB diblokir (403)
    $this->actingAs($stafTu)
        ->post("/admin/persuratan/{$issuedLetter->id}/cabut", [
            'revoked_reason' => 'Perbaikan tujuan instansi sesuai permintaan resmi pemohon.',
        ])
        ->assertRedirect();

    expect($issuedLetter->fresh()->status)->toBe('dicabut')
        ->and(DocumentVerification::query()->where('verification_code', $issuedQrCode)->value('status'))->toBe('dicabut');

    $this->get("/verifikasi/{$issuedQrCode}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('verification.status', 'dicabut'));

    $this->actingAs($wbRizky)
        ->get("/belajar/persuratan/{$issuedLetter->id}/pdf")
        ->assertForbidden();
});

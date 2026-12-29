<?php

use App\Models\AcademicYear;
use App\Models\DocumentVerification;
use App\Models\FinanceAccount;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menjaga keseimbangan jurnal ISAK 335, memproses unggah bukti bayar WB, mencetak kuitansi PDF/QR, dan menjalankan reversal atomik', function (): void {
    Storage::fake('local');

    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $wbRizky = User::query()->where('username', '202603001')->firstOrFail();
    $waliRahmat = User::query()->where('username', 'wali.rahmat')->firstOrFail();

    // 1. RBAC: Admin CMS & Operator Dapodik diblokir dari /admin/keuangan/tagihan & kas-jurnal
    $this->actingAs($adminCms)->get('/admin/keuangan/tagihan')->assertForbidden();
    $this->actingAs($operator)->get('/admin/keuangan/tagihan')->assertForbidden();
    $this->actingAs($operator)->get('/admin/keuangan/kas-jurnal')->assertForbidden();

    // 2. Pastikan seluruh jurnal hasil seeder seimbang Debit === Kredit
    $unbalancedCount = JournalEntry::query()
        ->whereRaw('ABS(total_debit - total_credit) > 0.005')
        ->count();
    expect($unbalancedCount)->toBe(0);

    // 3. Verifikasi QR publik Kuitansi seeded Rizky (KRS-KWT20260001) & unduh PDF
    $seededPayment = StudentPayment::query()->where('receipt_number', 'KWT-2026-0001')->firstOrFail();
    $this->get('/verifikasi/KRS-KWT20260001')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('verification.document_type', 'kuitansi')
            ->where('verification.status', 'valid'));

    $receiptPdf = $this->actingAs($wbRizky)
        ->get("/belajar/keuangan/kuitansi/{$seededPayment->id}/pdf")
        ->assertOk();
    expect($receiptPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $receiptPdf->getContent(), 0, 5))->toBe('%PDF-');

    // Anti-IDOR: Wali Rahmat (bukan wali Rizky) dilarang mengunduh kuitansi Rizky
    $this->actingAs($waliRahmat)
        ->get("/belajar/keuangan/kuitansi/{$seededPayment->id}/pdf")
        ->assertForbidden();

    // 4. Rizky mengunggah bukti bayar transfer sebagian Rp 75.000 pada tagihan November (belum mengubah saldo buku besar)
    $rizkyStudent = Student::query()->where('nis_local', '202603001')->firstOrFail();
    $openInvoice = StudentInvoice::query()
        ->where('student_id', $rizkyStudent->id)
        ->where('status', 'belum_bayar')
        ->firstOrFail();

    $bankOps = FinanceAccount::query()->where('code', '1102')->firstOrFail();
    $balanceBefore = (float) $bankOps->current_balance;

    // Anti-IDOR: Wali Rahmat tidak bisa mengirim bukti bayar atas tagihan milik Rizky
    $this->actingAs($waliRahmat)
        ->post('/belajar/keuangan/bukti-bayar', [
            'student_invoice_id' => $openInvoice->id,
            'payment_date' => '2026-11-10',
            'amount' => 75000,
            'payment_method' => 'transfer_bank',
            'proof_file' => UploadedFile::fake()->create('bukti-tidak-sah.pdf', 120, 'application/pdf'),
        ])
        ->assertForbidden();

    $this->actingAs($wbRizky)
        ->post('/belajar/keuangan/bukti-bayar', [
            'student_invoice_id' => $openInvoice->id,
            'payment_date' => '2026-11-10',
            'amount' => 75000,
            'payment_method' => 'transfer_bank',
            'reference_number' => 'TRF-RIZKY-NOV-01',
            'proof_file' => UploadedFile::fake()->create('bukti-transfer-rizky.pdf', 150, 'application/pdf'),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pendingPayment = StudentPayment::query()
        ->with('proofDocument')
        ->where('student_invoice_id', $openInvoice->id)
        ->where('status', 'menunggu_verifikasi')
        ->firstOrFail();

    $bankOps->refresh();
    $openInvoice->refresh();
    expect((float) $bankOps->current_balance)->toBe($balanceBefore)
        ->and((float) $openInvoice->paid_amount)->toBe(0.0)
        ->and($pendingPayment->proofDocument)->not->toBeNull();

    // Proteksi Private Storage bukti_bayar: Bendahara & Rizky boleh melihat, Wali Rahmat & Operator Dapodik -> 403
    $signedProofUrl = app(PrivateDocumentService::class)->temporarySignedUrl($pendingPayment->proofDocument);
    $this->actingAs($bendahara)->get($signedProofUrl)->assertOk();
    $this->actingAs($wbRizky)->get($signedProofUrl)->assertOk();
    $this->actingAs($waliRahmat)->get($signedProofUrl)->assertForbidden();
    $this->actingAs($operator)->get($signedProofUrl)->assertForbidden();

    // 5. Bendahara memverifikasi pembayaran -> saldo Bank Operasional +75.000, status tagihan 'sebagian', QR kuitansi terbit
    $this->actingAs($bendahara)
        ->post("/admin/keuangan/pembayaran/{$pendingPayment->id}/verifikasi", [
            'cash_account_id' => $bankOps->id,
            'notes' => 'Mutasi rekening terverifikasi.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pendingPayment->refresh();
    $openInvoice->refresh();
    $bankOps->refresh();

    expect($pendingPayment->status)->toBe('sah')
        ->and($pendingPayment->receipt_number)->not->toBeNull()
        ->and($openInvoice->status)->toBe('sebagian')
        ->and((float) $openInvoice->paid_amount)->toBe(75000.0)
        ->and((float) $bankOps->current_balance)->toBe($balanceBefore + 75000.0);

    $verification = DocumentVerification::query()->findOrFail($pendingPayment->document_verification_id);
    expect($verification->status)->toBe('valid');

    // 6. Bendahara melakukan Reversal pembayaran -> saldo kembali seperti semula, tagihan kembali 'belum_bayar', QR menjadi 'dicabut'
    $this->actingAs($bendahara)
        ->post("/admin/keuangan/pembayaran/{$pendingPayment->id}/batal", [
            'reversal_reason' => 'Koreksi pencatatan ganda atas mutasi transfer.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pendingPayment->refresh();
    $openInvoice->refresh();
    $bankOps->refresh();
    $verification->refresh();

    expect($pendingPayment->status)->toBe('dibatalkan')
        ->and($openInvoice->status)->toBe('belum_bayar')
        ->and((float) $openInvoice->paid_amount)->toBe(0.0)
        ->and((float) $bankOps->current_balance)->toBe($balanceBefore)
        ->and($verification->status)->toBe('dicabut')
        ->and($verification->revoked_reason)->toBe('Koreksi pencatatan ganda atas mutasi transfer.');

    // Setelah reversal, kuitansi tidak dapat diunduh lagi dari portal belajar
    $this->actingAs($wbRizky)
        ->get("/belajar/keuangan/kuitansi/{$pendingPayment->id}/pdf")
        ->assertForbidden();

    // Uji penerbitan tagihan baru oleh Bendahara
    $ay = AcademicYear::query()->where('is_active', true)->firstOrFail();
    $this->actingAs($bendahara)
        ->post('/admin/keuangan/tagihan/terbitkan', [
            'academic_year_id' => $ay->id,
            'target_mode' => 'satuan',
            'student_id' => $rizkyStudent->id,
            'title' => 'Biaya Modul Praktik Mandiri',
            'period_label' => 'Desember 2026',
            'due_date' => '2026-12-28',
            'gross_amount' => 50000,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

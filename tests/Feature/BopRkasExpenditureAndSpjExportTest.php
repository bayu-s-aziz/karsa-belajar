<?php

use App\Models\BopBudgetItem;
use App\Models\BopExpenditure;
use App\Models\FinanceAccount;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('menegakkan anti-overbudget RKAS, anti-saldo negatif BOP, privasi nota BOP, reversal, serta ekspor PDF/Excel BKU dan SPJ BOP', function (): void {
    Storage::fake('local');

    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $wbRizky = User::query()->where('username', '202603001')->firstOrFail();

    $bopCash = FinanceAccount::query()->where('code', '1103')->firstOrFail();
    $posBop05 = BopBudgetItem::query()->where('component_code', 'BOP-05')->firstOrFail();
    $posBop03 = BopBudgetItem::query()->where('component_code', 'BOP-03')->firstOrFail();

    // 1. RBAC: Non-BOP roles diblokir dari /admin/keuangan/bop
    $this->actingAs($operator)->get('/admin/keuangan/bop')->assertForbidden();
    $this->actingAs($stafTu)->get('/admin/keuangan/bop')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/keuangan/bop')->assertForbidden();

    // 2. Anti-Overbudget RKAS: BOP-05 memiliki pagu Rp 7.000.000, realisasi Rp 4.500.000 (sisa Rp 2.500.000)
    //    Mencoba belanja Rp 3.000.000 harus ditolak validasi tanpa mengubah saldo kas BOP
    $bopBalanceBefore = (float) $bopCash->current_balance;
    $realizedBefore = (float) $posBop05->realized_amount;

    $this->actingAs($bendahara)
        ->post('/admin/keuangan/bop/belanja', [
            'bop_budget_item_id' => $posBop05->id,
            'cash_account_id' => $bopCash->id,
            'expenditure_date' => '2026-11-18',
            'recipient_name' => 'CV Vendor Internet',
            'description' => 'Percobaan belanja melebihi sisa pagu RKAS',
            'amount' => 3000000,
            'payment_method' => 'transfer_bank',
            'proof_file' => UploadedFile::fake()->create('nota-overbudget.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('amount');

    $bopCash->refresh();
    $posBop05->refresh();
    expect((float) $bopCash->current_balance)->toBe($bopBalanceBefore)
        ->and((float) $posBop05->realized_amount)->toBe($realizedBefore);

    // 3. Menolak penurunan pagu RKAS di bawah realisasi berjalan
    $this->actingAs($bendahara)
        ->put("/admin/keuangan/bop/rkas/{$posBop05->id}", [
            'academic_year_id' => $posBop05->academic_year_id,
            'fiscal_year' => 2026,
            'component_code' => 'BOP-05',
            'juknis_category' => $posBop05->juknis_category,
            'component_name' => $posBop05->component_name,
            'expense_account_id' => $posBop05->expense_account_id,
            'allocated_amount' => 4000000, // lebih rendah dari realisasi 4.500.000
        ])
        ->assertSessionHasErrors('allocated_amount');

    // 4. Belanja BOP sah Rp 2.000.000 pada BOP-03 + unggah nota_bop privat
    $this->actingAs($bendahara)
        ->post('/admin/keuangan/bop/belanja', [
            'bop_budget_item_id' => $posBop03->id,
            'cash_account_id' => $bopCash->id,
            'expenditure_date' => '2026-11-20',
            'recipient_name' => 'Percetakan Soal Ujian Bandung',
            'description' => 'Penggandaan lembar soal dan berita acara simulasi UPK',
            'amount' => 2000000,
            'payment_method' => 'transfer_bank',
            'proof_file' => UploadedFile::fake()->create('nota-upk-resmi.pdf', 140, 'application/pdf'),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $createdExp = BopExpenditure::query()
        ->with('proofDocument')
        ->where('bop_budget_item_id', $posBop03->id)
        ->latest('id')
        ->firstOrFail();

    $bopCash->refresh();
    $posBop03->refresh();

    expect((float) $bopCash->current_balance)->toBe($bopBalanceBefore - 2000000.0)
        ->and((float) $posBop03->realized_amount)->toBe(2000000.0)
        ->and($createdExp->proofDocument)->not->toBeNull();

    // 5. Proteksi Private Storage nota_bop: HANYA Bendahara & Ketua PKBM boleh membuka; selain itu 403 Forbidden
    $notaSignedUrl = app(PrivateDocumentService::class)->temporarySignedUrl($createdExp->proofDocument);
    $this->actingAs($bendahara)->get($notaSignedUrl)->assertOk();
    $this->actingAs($ketua)->get($notaSignedUrl)->assertOk();
    $this->actingAs($operator)->get($notaSignedUrl)->assertForbidden();
    $this->actingAs($stafTu)->get($notaSignedUrl)->assertForbidden();
    $this->actingAs($adminCms)->get($notaSignedUrl)->assertForbidden();
    $this->actingAs($tutorBudi)->get($notaSignedUrl)->assertForbidden();
    $this->actingAs($wbRizky)->get($notaSignedUrl)->assertForbidden();

    // 6. Anti-Saldo Kas BOP Negatif: naikkan pagu BOP-03 melampaui saldo kas lalu coba belanja melampaui saldo kas 1103
    $posBop03->update(['allocated_amount' => 100000000.00]);
    $exceedingCash = (float) $bopCash->current_balance + 500000.0;

    $this->actingAs($bendahara)
        ->post('/admin/keuangan/bop/belanja', [
            'bop_budget_item_id' => $posBop03->id,
            'cash_account_id' => $bopCash->id,
            'expenditure_date' => '2026-11-22',
            'recipient_name' => 'Vendor Melebihi Saldo Kas',
            'description' => 'Harus ditolak oleh validasi anti-saldo negatif',
            'amount' => $exceedingCash,
            'payment_method' => 'transfer_bank',
            'proof_file' => UploadedFile::fake()->create('nota-negatif.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('amount');

    // 7. Reversal belanja BOP memulihkan pagu RKAS & saldo Rekening BOP (1103)
    $this->actingAs($bendahara)
        ->post("/admin/keuangan/bop/belanja/{$createdExp->id}/batal", [
            'reversal_reason' => 'Koreksi salah rekening pos belanja UPK.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $createdExp->refresh();
    $bopCash->refresh();
    $posBop03->refresh();

    expect($createdExp->status)->toBe('dibatalkan')
        ->and((float) $bopCash->current_balance)->toBe($bopBalanceBefore)
        ->and((float) $posBop03->realized_amount)->toBe(0.0);

    // 8. Ekspor PDF BKU, PDF SPJ BOP, serta Excel .xlsx (BKU & SPJ BOP)
    $bkuPdf = $this->actingAs($bendahara)
        ->get('/admin/keuangan/kas-jurnal/bku-pdf?dari=2026-01-01&sampai=2026-12-31')
        ->assertOk();
    expect($bkuPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $bkuPdf->getContent(), 0, 5))->toBe('%PDF-');

    $spjPdf = $this->actingAs($bendahara)
        ->get('/admin/keuangan/bop/spj-pdf?tahun=2026')
        ->assertOk();
    expect($spjPdf->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr((string) $spjPdf->getContent(), 0, 5))->toBe('%PDF-');

    $spjExcel = $this->actingAs($bendahara)
        ->get('/admin/keuangan/bop/spj-excel?tahun=2026')
        ->assertOk();
    expect($spjExcel->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $bkuExcel = $this->actingAs($bendahara)
        ->get('/admin/keuangan/kas-jurnal/bku-excel?dari=2026-01-01&sampai=2026-12-31')
        ->assertOk();
    expect($bkuExcel->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

<?php

use App\Models\FinanceAccount;
use App\Models\StudentInvoice;
use App\Models\StudentScholarship;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('membatasi persetujuan beasiswa khusus Ketua PKBM, menerapkan potongan berjurnal ISAK 335, dan menjaga label ramah privasi di portal WB', function (): void {
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $waliRahmat = User::query()->where('username', 'wali.rahmat')->firstOrFail();

    $pendingScholarship = StudentScholarship::query()
        ->where('scholarship_code', 'SCH-2026-0003')
        ->firstOrFail();

    // 1. Bendahara & Operator dapat melihat daftar beasiswa, tetapi DILARANG menyetujui (403 Forbidden)
    $this->actingAs($bendahara)->get('/admin/keuangan/beasiswa')->assertOk();
    $this->actingAs($operator)->get('/admin/keuangan/beasiswa')->assertOk();

    $this->actingAs($bendahara)
        ->post("/admin/keuangan/beasiswa/{$pendingScholarship->id}/keputusan", [
            'decision' => 'disetujui',
            'apply_to_open_invoices' => true,
        ])
        ->assertForbidden();

    $this->actingAs($operator)
        ->post("/admin/keuangan/beasiswa/{$pendingScholarship->id}/keputusan", [
            'decision' => 'disetujui',
            'apply_to_open_invoices' => true,
        ])
        ->assertForbidden();

    // 2. Ketua PKBM menyetujui pengajuan beasiswa Rp 50.000 -> otomatis diterapkan ke tagihan Rp 120.000 menjadi neto Rp 70.000
    $openInvoice = StudentInvoice::query()
        ->where('student_id', $pendingScholarship->student_id)
        ->where('status', 'belum_bayar')
        ->firstOrFail();

    $subsidyAccount = FinanceAccount::query()->where('code', '5101')->firstOrFail();
    $receivableAccount = FinanceAccount::query()->where('code', '1201')->firstOrFail();
    $subsidyBefore = (float) $subsidyAccount->current_balance;
    $receivableBefore = (float) $receivableAccount->current_balance;

    $this->actingAs($ketua)
        ->post("/admin/keuangan/beasiswa/{$pendingScholarship->id}/keputusan", [
            'decision' => 'disetujui',
            'approval_notes' => 'Disahkan oleh Ketua PKBM sesuai verifikasi.',
            'apply_to_open_invoices' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pendingScholarship->refresh();
    $openInvoice->refresh();
    $subsidyAccount->refresh();
    $receivableAccount->refresh();

    expect($pendingScholarship->status)->toBe('disetujui')
        ->and($pendingScholarship->approved_by)->toBe($ketua->id)
        ->and((float) $openInvoice->discount_amount)->toBe(50000.0)
        ->and((float) $openInvoice->net_amount)->toBe(70000.0)
        ->and($openInvoice->scholarship_public_label)->toBe('Subsidi Pendidikan Kesetaraan')
        ->and((float) $subsidyAccount->current_balance)->toBe($subsidyBefore + 50000.0)
        ->and((float) $receivableAccount->current_balance)->toBe($receivableBefore - 50000.0);

    // 3. Perlindungan Privasi di Portal /belajar/keuangan (Wali Rahmat — anak Siti Aisyah berkategori internal 'dhuafa')
    //    Portal WAJIB menampilkan label ramah privasi "Beasiswa Karsa Peduli Pendidikan" dan TIDAK BOLEH membocorkan kata "dhuafa"
    $this->actingAs($waliRahmat)
        ->get('/belajar/keuangan')
        ->assertOk()
        ->assertSee('Beasiswa Karsa Peduli Pendidikan')
        ->assertDontSee('dhuafa')
        ->assertDontSee('yatim_piatu')
        ->assertDontSee('penerima_bansos');
});

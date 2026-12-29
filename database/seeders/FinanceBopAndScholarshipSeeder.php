<?php

namespace Database\Seeders;

use App\Actions\Finance\IssueStudentInvoicesAction;
use App\Actions\Finance\RecordBopExpenditureAction;
use App\Actions\Finance\RecordCashReceiptAction;
use App\Actions\Finance\RecordOrConfirmStudentPaymentAction;
use App\Models\AcademicYear;
use App\Models\BopBudgetItem;
use App\Models\DocumentSequence;
use App\Models\EducationProgram;
use App\Models\FeeComponent;
use App\Models\FinanceAccount;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\StudentScholarship;
use App\Models\User;
use Illuminate\Database\Seeder;

class FinanceBopAndScholarshipSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('code', '2026-2027')->firstOrFail();
        $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
        $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
        $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();

        // 1. Bagan Akun (Chart of Accounts) sesuai ISAK 335 Entitas Berorientasi Nonlaba
        $accountsConfig = [
            ['1101', 'Kas Tunai Operasional PKBM', 'aset', 'debit', 'tanpa_pembatasan', true, false],
            ['1102', 'Rekening Bank Operasional PKBM', 'aset', 'debit', 'tanpa_pembatasan', true, false],
            ['1103', 'Rekening Bank Khusus Dana BOP Kesetaraan', 'aset', 'debit', 'dengan_pembatasan', true, true],
            ['1201', 'Piutang Iuran & Biaya Pendidikan Warga Belajar', 'aset', 'debit', 'tanpa_pembatasan', false, false],
            ['2101', 'Titipan / Uang Muka Warga Belajar', 'liabilitas', 'kredit', 'tanpa_pembatasan', false, false],
            ['3101', 'Aset Neto Tanpa Pembatasan dari Pemberi Sumber Daya', 'aset_neto', 'kredit', 'tanpa_pembatasan', false, false],
            ['3102', 'Aset Neto Dengan Pembatasan dari Pemberi Sumber Daya (BOP)', 'aset_neto', 'kredit', 'dengan_pembatasan', false, false],
            ['4101', 'Penghasilan Kontribusi Pendidikan & Iuran Warga Belajar', 'penghasilan', 'kredit', 'tanpa_pembatasan', false, false],
            ['4201', 'Penghasilan Bantuan Pemerintah — BOP Kesetaraan', 'penghasilan', 'kredit', 'dengan_pembatasan', false, false],
            ['4301', 'Sumbangan & Donasi Masyarakat / Mitra Pendidikan', 'penghasilan', 'kredit', 'tanpa_pembatasan', false, false],
            ['5101', 'Beban Subsidi Beasiswa & Keringanan Warga Belajar', 'beban', 'debit', 'tanpa_pembatasan', false, false],
            ['5201', 'Beban Penyelenggaraan Pembelajaran & Modul (BOP)', 'beban', 'debit', 'dengan_pembatasan', false, false],
            ['5202', 'Beban Evaluasi Pembelajaran, e-Rapor & UPK (BOP)', 'beban', 'debit', 'dengan_pembatasan', false, false],
            ['5203', 'Beban Sarana Belajar, Praktik Keterampilan & TBM (BOP)', 'beban', 'debit', 'dengan_pembatasan', false, false],
            ['5204', 'Beban Operasional Daya, Jasa & Pelaporan Dapodik (BOP)', 'beban', 'debit', 'dengan_pembatasan', false, false],
            ['5301', 'Beban Operasional & Honorarium Rutin Lembaga (Non-BOP)', 'beban', 'debit', 'tanpa_pembatasan', false, false],
        ];

        $accounts = [];
        foreach ($accountsConfig as [$code, $name, $cat, $normal, $restriction, $isCash, $isBop]) {
            $accounts[$code] = FinanceAccount::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'category' => $cat,
                    'normal_balance' => $normal,
                    'fund_restriction' => $restriction,
                    'is_cash_account' => $isCash,
                    'is_bop_cash' => $isBop,
                    'is_system' => true,
                    'is_active' => true,
                ],
            );
        }

        // 2. Master Komponen Biaya Pendidikan per Program
        $programs = EducationProgram::query()->get()->keyBy('code');
        $feeComponentsConfig = [
            ['IUR-PA', 'Iuran Operasional Bulanan Paket A', 'PAKET_A', 'iuran_bulanan', 'bulanan', 75000.00, true],
            ['IUR-PB', 'Iuran Operasional Bulanan Paket B', 'PAKET_B', 'iuran_bulanan', 'bulanan', 120000.00, true],
            ['IUR-PC', 'Iuran Operasional Bulanan Paket C', 'PAKET_C', 'iuran_bulanan', 'bulanan', 150000.00, true],
            ['PRK-LS', 'Biaya Bahan Praktik Kursus Keterampilan', 'LIFE_SKILLS', 'modul_keterampilan', 'semester', 200000.00, true],
            ['KAK-FREE', 'Layanan Pendidikan Keaksaraan (Gratis Masyarakat)', 'KEAKSARAAN', 'iuran_bulanan', 'semester', 0.00, false],
        ];

        $feeComponents = [];
        foreach ($feeComponentsConfig as [$code, $name, $progCode, $cat, $freq, $amount, $mandatory]) {
            $feeComponents[$code] = FeeComponent::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'education_program_id' => $programs[$progCode]->id ?? null,
                    'category' => $cat,
                    'billing_frequency' => $freq,
                    'default_amount' => $amount,
                    'is_mandatory' => $mandatory,
                    'is_active' => true,
                ],
            );
        }

        // Hindari duplikasi transaksi akuntansi apabila seeder dipanggil ulang pada database yang sama
        if (JournalEntry::query()->exists()) {
            return;
        }

        $cashReceiptAction = app(RecordCashReceiptAction::class);
        $issueInvoiceAction = app(IssueStudentInvoicesAction::class);
        $paymentAction = app(RecordOrConfirmStudentPaymentAction::class);
        $bopExpAction = app(RecordBopExpenditureAction::class);

        // 3. Saldo Awal & Donasi Operasional PKBM (Jurnal Berpasangan Sah)
        $cashReceiptAction->recordGeneralReceipt(
            cashAccount: $accounts['1101'],
            creditAccount: $accounts['3101'],
            entryDate: '2026-07-15',
            amount: 5000000.00,
            description: 'Saldo Awal Kas Tunai Operasional Tahun Ajaran 2026/2027',
            actor: $bendahara,
            academicYearId: $academicYear->id,
        );

        $cashReceiptAction->recordGeneralReceipt(
            cashAccount: $accounts['1102'],
            creditAccount: $accounts['4301'],
            entryDate: '2026-08-05',
            amount: 12000000.00,
            description: 'Donasi Mitra Pendidikan & CSR Yayasan untuk Dukungan Beasiswa PKBM',
            actor: $bendahara,
            academicYearId: $academicYear->id,
        );

        // 4. Seed Beasiswa & Keringanan WB (dengan Label Ramah Privasi)
        $rizky = Student::query()->where('nis_local', '202603001')->firstOrFail();
        $siti = Student::query()->where('nis_local', '202602002')->firstOrFail();
        $paketAStudent = Student::query()
            ->where('education_program_id', $programs['PAKET_A']->id)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->firstOrFail();
        $pendingScholarshipWb = Student::query()
            ->where('education_program_id', $programs['PAKET_B']->id)
            ->where('status', 'aktif')
            ->where('id', '!=', $siti->id)
            ->orderBy('id')
            ->firstOrFail();

        StudentScholarship::query()->create([
            'scholarship_code' => 'SCH-2026-0001',
            'student_id' => $siti->id,
            'academic_year_id' => $academicYear->id,
            'fee_component_id' => null,
            'aid_category' => 'dhuafa',
            'public_friendly_label' => 'Beasiswa Karsa Peduli Pendidikan',
            'discount_type' => 'persentase',
            'discount_value' => 50.00,
            'status' => 'disetujui',
            'submission_notes' => 'Verifikasi surat keterangan keluarga oleh tim wali rombel Paket B.',
            'proposed_by' => $bendahara->id,
            'approved_by' => $ketua->id,
            'approved_at' => now()->subDays(30),
            'approval_notes' => 'Disetujui potongan 50% selama Tahun Ajaran 2026/2027.',
        ]);

        StudentScholarship::query()->create([
            'scholarship_code' => 'SCH-2026-0002',
            'student_id' => $paketAStudent->id,
            'academic_year_id' => $academicYear->id,
            'fee_component_id' => null,
            'aid_category' => 'yatim_piatu',
            'public_friendly_label' => 'Beasiswa Pembebasan Biaya Penuh PKBM',
            'discount_type' => 'pembebasan_penuh',
            'discount_value' => 100.00,
            'status' => 'disetujui',
            'submission_notes' => 'Prioritas pembebasan biaya penuh untuk Warga Belajar Paket A.',
            'proposed_by' => $operator->id,
            'approved_by' => $ketua->id,
            'approved_at' => now()->subDays(28),
            'approval_notes' => 'Disetujui pembebasan biaya pendidikan 100%.',
        ]);

        StudentScholarship::query()->create([
            'scholarship_code' => 'SCH-2026-0003',
            'student_id' => $pendingScholarshipWb->id,
            'academic_year_id' => $academicYear->id,
            'fee_component_id' => $feeComponents['IUR-PB']->id,
            'aid_category' => 'penerima_bansos',
            'public_friendly_label' => 'Subsidi Pendidikan Kesetaraan',
            'discount_type' => 'nominal_tetap',
            'discount_value' => 50000.00,
            'status' => 'diajukan',
            'submission_notes' => 'Pemegang kartu KIP/PKH aktif — diusulkan potongan Rp 50.000/bulan.',
            'proposed_by' => $operator->id,
        ]);

        // 5. Seed Tagihan & Pembayaran Nyata (Jurnal ISAK 335 + Kuitansi QR KRS-KWT20260001)
        [$rizkyOctInv] = $issueInvoiceAction->execute(
            academicYear: $academicYear,
            studentIds: [$rizky->id],
            title: 'Iuran Operasional Paket C — Oktober 2026',
            periodLabel: 'Oktober 2026',
            dueDate: '2026-10-20',
            grossAmount: 150000.00,
            actor: $bendahara,
            feeComponent: $feeComponents['IUR-PC'],
            issueDate: '2026-10-01',
        );

        $paymentAction->recordAndConfirm(
            invoice: $rizkyOctInv,
            cashAccount: $accounts['1102'],
            amount: 150000.00,
            paymentDate: '2026-10-12',
            paymentMethod: 'transfer_bank',
            actor: $bendahara,
            referenceNumber: 'TRF-BCA-20261012-001',
            notes: 'Pelunasan iuran Oktober 2026 via transfer bank operasional.',
        );

        $issueInvoiceAction->execute(
            academicYear: $academicYear,
            studentIds: [$rizky->id],
            title: 'Iuran Operasional Paket C — November 2026',
            periodLabel: 'November 2026',
            dueDate: '2026-11-20',
            grossAmount: 150000.00,
            actor: $bendahara,
            feeComponent: $feeComponents['IUR-PC'],
            issueDate: '2026-11-01',
        );

        // Siti Aisyah (otomatis terpotong 50% Beasiswa Karsa Peduli Pendidikan -> neto Rp 60.000)
        [$sitiOctInv] = $issueInvoiceAction->execute(
            academicYear: $academicYear,
            studentIds: [$siti->id],
            title: 'Iuran Operasional Paket B — Oktober 2026',
            periodLabel: 'Oktober 2026',
            dueDate: '2026-10-20',
            grossAmount: 120000.00,
            actor: $bendahara,
            feeComponent: $feeComponents['IUR-PB'],
            issueDate: '2026-10-01',
        );

        $paymentAction->recordAndConfirm(
            invoice: $sitiOctInv,
            cashAccount: $accounts['1101'],
            amount: 60000.00,
            paymentDate: '2026-10-14',
            paymentMethod: 'tunai',
            actor: $bendahara,
            notes: 'Pembayaran tunai melalui wali di sekretariat PKBM.',
        );

        $issueInvoiceAction->execute(
            academicYear: $academicYear,
            studentIds: [$siti->id],
            title: 'Iuran Operasional Paket B — November 2026',
            periodLabel: 'November 2026',
            dueDate: '2026-11-20',
            grossAmount: 120000.00,
            actor: $bendahara,
            feeComponent: $feeComponents['IUR-PB'],
            issueDate: '2026-11-01',
        );

        // Paket A Bebas Biaya Penuh (100% Beasiswa -> status bebas_biaya)
        $issueInvoiceAction->execute(
            academicYear: $academicYear,
            studentIds: [$paketAStudent->id],
            title: 'Iuran Operasional Paket A — Oktober 2026',
            periodLabel: 'Oktober 2026',
            dueDate: '2026-10-20',
            grossAmount: 75000.00,
            actor: $bendahara,
            feeComponent: $feeComponents['IUR-PA'],
            issueDate: '2026-10-01',
        );

        // Tagihan untuk WB calon beasiswa tertunda agar mudah diuji penerapannya oleh Ketua PKBM
        $issueInvoiceAction->execute(
            academicYear: $academicYear,
            studentIds: [$pendingScholarshipWb->id],
            title: 'Iuran Operasional Paket B — November 2026',
            periodLabel: 'November 2026',
            dueDate: '2026-11-20',
            grossAmount: 120000.00,
            actor: $bendahara,
            feeComponent: $feeComponents['IUR-PB'],
            issueDate: '2026-11-01',
        );

        // 6. Pencairan Dana BOP Kesetaraan TA 2026 & RKAS per Pos Juknis Kemendikdasmen
        $cashReceiptAction->recordBopGrant(
            academicYear: $academicYear,
            fiscalYear: 2026,
            stageLabel: 'Tahap I (50% Pagu Tahunan)',
            receivedDate: '2026-08-10',
            amount: 60000000.00,
            cashAccount: $accounts['1103'],
            actor: $bendahara,
            sp2dNumber: 'SP2D-BOP-3273/2026/08814',
            notes: 'Pencairan Dana BOP Kesetaraan Reguler Kemendikdasmen TA 2026 Tahap I.',
        );

        $rkasConfig = [
            ['BOP-01', 'standar_isi_kurikulum', 'Penggandaan Modul Kurikulum Merdeka & Koleksi Buku TBM', '5201', 15000000.00],
            ['BOP-02', 'penyelenggaraan_pembelajaran', 'Penyelenggaraan Tutorial, Pendampingan Belajar & Narasumber', '5201', 18000000.00],
            ['BOP-03', 'evaluasi_upk', 'Pelaksanaan Asesmen Sumatif, e-Rapor & Ujian Pendidikan Kesetaraan (UPK)', '5202', 10000000.00],
            ['BOP-04', 'sarana_tbm_praktik', 'Bahan Habis Pakai Praktik Keterampilan & Perawatan Ruang Belajar', '5203', 10000000.00],
            ['BOP-05', 'daya_jasa_pelaporan', 'Langganan Internet Pembelajaran, Listrik & Pelaporan Dapodik', '5204', 7000000.00],
        ];

        $budgetItems = [];
        foreach ($rkasConfig as [$code, $cat, $name, $expAccCode, $alloc]) {
            $budgetItems[$code] = BopBudgetItem::query()->create([
                'academic_year_id' => $academicYear->id,
                'fiscal_year' => 2026,
                'component_code' => $code,
                'juknis_category' => $cat,
                'component_name' => $name,
                'expense_account_id' => $accounts[$expAccCode]->id,
                'unit_label' => 'Paket Kegiatan',
                'allocated_amount' => $alloc,
                'realized_amount' => 0.00,
                'created_by' => $bendahara->id,
            ]);
        }

        // 7. Realisasi Belanja BOP Sah Lengkap dengan Bukti Nota PDF di Private Storage
        $samplePdfBytes = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\n%%EOF\n";

        $expendituresSeed = [
            ['BOP-01', '2026-08-22', 'Percetakan Pustaka Mandiri Bandung', 'Cetak 45 eksemplar Modul Matematika & Literasi Paket B/C Fase D-E', 6500000.00, 'transfer_bank', 'nota-bop-01-modul.pdf'],
            ['BOP-02', '2026-09-18', 'Tim Tutor & Praktisi Keterampilan', 'Honorarium pendampingan tutorial intensif & narasumber praktik UMKM', 8000000.00, 'transfer_bank', 'nota-bop-02-tutorial.pdf'],
            ['BOP-04', '2026-10-08', 'CV Graha Sarana Edukasi', 'Pengadaan bahan praktik desain kemasan & tata boga studio PKBM', 5500000.00, 'transfer_bank', 'nota-bop-04-praktik.pdf'],
            ['BOP-05', '2026-11-05', 'PT Telkom & PLN Layanan Pendidikan', 'Pembayaran langganan internet ruang belajar & daya listrik triwulan III', 4500000.00, 'transfer_bank', 'nota-bop-05-dayajasa.pdf'],
        ];

        foreach ($expendituresSeed as [$posCode, $date, $recipient, $desc, $amt, $method, $filename]) {
            $bopExpAction->execute(
                budgetItem: $budgetItems[$posCode],
                cashAccount: $accounts['1103'],
                expenditureDate: $date,
                recipientName: $recipient,
                description: $desc,
                amount: $amt,
                paymentMethod: $method,
                actor: $bendahara,
                rawProofContent: $samplePdfBytes,
                rawProofFilename: $filename,
                rawProofMime: 'application/pdf',
            );
        }

        DocumentSequence::query()->updateOrCreate(['sequence_key' => 'SCH-2026'], ['last_number' => 10]);
    }
}

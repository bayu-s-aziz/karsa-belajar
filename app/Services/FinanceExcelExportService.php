<?php

namespace App\Services;

use App\Models\BopBudgetItem;
use App\Models\BopExpenditure;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinanceExcelExportService
{
    public function __construct(
        private readonly BkuLedgerQueryService $bkuQuery,
    ) {}

    public function downloadBkuWorkbook(string $fromDate, string $toDate, ?int $cashAccountId = null): BinaryFileResponse
    {
        $bku = $this->bkuQuery->buildBku($fromDate, $toDate, $cashAccountId);
        $tempPath = tempnam(sys_get_temp_dir(), 'karsa_bku_').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($tempPath);
        $writer->getCurrentSheet()->setName('Buku Kas Umum');

        $writer->addRow(Row::fromValues(['BUKU KAS UMUM (BKU) — PKBM KARSA BELAJAR'], detectFormulas: false));
        $writer->addRow(Row::fromValues(["Periode: {$fromDate} s.d. {$toDate}"], detectFormulas: false));
        $writer->addRow(Row::fromValues([], detectFormulas: false));
        $writer->addRow(Row::fromValues([
            'Tanggal',
            'No. Jurnal / Bukti',
            'Kode Akun',
            'Akun Kas / Bank',
            'Kategori',
            'Uraian Transaksi',
            'Penerimaan / Debit (Rp)',
            'Pengeluaran / Kredit (Rp)',
            'Saldo Berjalan (Rp)',
            'Status',
        ], detectFormulas: false));

        $writer->addRow(Row::fromValues([
            $fromDate,
            'SALDO-AWAL',
            '-',
            'Saldo Awal Periode',
            '-',
            'Saldo Awal Kas / Bank Sebelum Periode',
            0.0,
            0.0,
            $bku['opening_balance'],
            'diposting',
        ], detectFormulas: false));

        foreach ($bku['rows'] as $row) {
            $writer->addRow(Row::fromValues([
                $row['entry_date'],
                $row['entry_number'],
                $row['account_code'],
                $row['account_name'],
                $row['reference_type'],
                $row['description'],
                $row['debit'],
                $row['credit'],
                $row['running_balance'],
                $row['status'],
            ], detectFormulas: false));
        }

        $writer->addRow(Row::fromValues([
            $toDate,
            'TOTAL',
            '-',
            'Saldo Akhir Periode',
            '-',
            'Jumlah Mutasi & Saldo Akhir BKU',
            $bku['total_receipts'],
            $bku['total_disbursements'],
            $bku['closing_balance'],
            'sah',
        ], detectFormulas: false));

        $writer->close();

        return response()->download($tempPath, "bku-pkbm-{$fromDate}-sd-{$toDate}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function downloadBopSpjWorkbook(int $fiscalYear): BinaryFileResponse
    {
        $fromDate = "{$fiscalYear}-01-01";
        $toDate = "{$fiscalYear}-12-31";
        $bkuBop = $this->bkuQuery->buildBku($fromDate, $toDate, null, true);

        $budgetItems = BopBudgetItem::query()
            ->where('fiscal_year', $fiscalYear)
            ->with('expenseAccount:id,code,name')
            ->orderBy('component_code')
            ->get();

        $expenditures = BopExpenditure::query()
            ->whereHas('budgetItem', fn ($q) => $q->where('fiscal_year', $fiscalYear))
            ->where('status', 'sah')
            ->with(['budgetItem:id,component_code,component_name,juknis_category'])
            ->orderBy('expenditure_date')
            ->orderBy('voucher_number')
            ->get();

        $tempPath = tempnam(sys_get_temp_dir(), 'karsa_bop_spj_').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($tempPath);

        // Sheet 1: Rekap RKAS BOP
        $writer->getCurrentSheet()->setName('Rekap RKAS BOP');
        $writer->addRow(Row::fromValues(["REKAPITULASI REALISASI RKAS & SPJ DANA BOP KESETARAAN TA {$fiscalYear}"], detectFormulas: false));
        $writer->addRow(Row::fromValues([], detectFormulas: false));
        $writer->addRow(Row::fromValues([
            'Kode Pos',
            'Kategori Juknis',
            'Uraian Komponen RKAS',
            'Akun Beban ISAK 335',
            'Pagu RKAS (Rp)',
            'Realisasi SPJ Sah (Rp)',
            'Sisa Pagu (Rp)',
            'Serapan (%)',
        ], detectFormulas: false));

        $totalAlloc = 0.0;
        $totalReal = 0.0;
        foreach ($budgetItems as $item) {
            $alloc = (float) $item->allocated_amount;
            $real = (float) $item->realized_amount;
            $rem = $item->remainingBudget();
            $pct = $alloc > 0.0 ? round(($real / $alloc) * 100, 2) : 0.0;
            $totalAlloc = round($totalAlloc + $alloc, 2);
            $totalReal = round($totalReal + $real, 2);

            $writer->addRow(Row::fromValues([
                $item->component_code,
                $item->juknis_category,
                $item->component_name,
                ($item->expenseAccount?->code ?? '-').' — '.($item->expenseAccount?->name ?? '-'),
                $alloc,
                $real,
                $rem,
                $pct,
            ], detectFormulas: false));
        }

        $writer->addRow(Row::fromValues([
            'TOTAL',
            '-',
            'JUMLAH KESELURUHAN RKAS BOP',
            '-',
            $totalAlloc,
            $totalReal,
            round(max(0.0, $totalAlloc - $totalReal), 2),
            $totalAlloc > 0.0 ? round(($totalReal / $totalAlloc) * 100, 2) : 0.0,
        ], detectFormulas: false));

        // Sheet 2: Rincian SPJ BOP
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Rincian SPJ BOP');
        $writer->addRow(Row::fromValues([
            'No. Bukti SPJ',
            'Tanggal Belanja',
            'Kode Pos RKAS',
            'Komponen RKAS',
            'Penerima / Toko',
            'Uraian Belanja',
            'Metode Bayar',
            'Nominal (Rp)',
        ], detectFormulas: false));

        foreach ($expenditures as $exp) {
            $writer->addRow(Row::fromValues([
                $exp->voucher_number,
                $exp->expenditure_date->toDateString(),
                $exp->budgetItem?->component_code ?? '-',
                $exp->budgetItem?->component_name ?? '-',
                $exp->recipient_name,
                $exp->description,
                $exp->payment_method,
                (float) $exp->amount,
            ], detectFormulas: false));
        }

        // Sheet 3: BKU Khusus BOP
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('BKU Dana BOP');
        $writer->addRow(Row::fromValues([
            'Tanggal',
            'No. Jurnal',
            'Uraian',
            'Penerimaan / Debit (Rp)',
            'Pengeluaran / Kredit (Rp)',
            'Saldo Berjalan (Rp)',
        ], detectFormulas: false));

        foreach ($bkuBop['rows'] as $row) {
            $writer->addRow(Row::fromValues([
                $row['entry_date'],
                $row['entry_number'],
                $row['description'],
                $row['debit'],
                $row['credit'],
                $row['running_balance'],
            ], detectFormulas: false));
        }

        $writer->close();

        return response()->download($tempPath, "rekap-spj-bku-bop-{$fiscalYear}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}

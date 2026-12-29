<?php

namespace App\Actions\Finance;

use App\Models\AcademicYear;
use App\Models\BopGrantReceipt;
use App\Models\FinanceAccount;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordCashReceiptAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
        private readonly SequenceGeneratorService $sequence,
    ) {}

    public function recordBopGrant(
        AcademicYear $academicYear,
        int $fiscalYear,
        string $stageLabel,
        string $receivedDate,
        float $amount,
        FinanceAccount $cashAccount,
        User $actor,
        ?string $sp2dNumber = null,
        ?string $notes = null,
    ): BopGrantReceipt {
        $cleanAmount = round($amount, 2);
        if ($cleanAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pencairan dana BOP harus lebih besar dari Rp 0.',
            ]);
        }

        if (! $cashAccount->is_cash_account || ! $cashAccount->is_bop_cash) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Dana BOP Kesetaraan wajib masuk ke Rekening Bank Khusus Dana BOP (1103).',
            ]);
        }

        $bopIncomeAccount = FinanceAccount::query()->where('code', '4201')->firstOrFail();

        return DB::transaction(function () use (
            $academicYear,
            $fiscalYear,
            $stageLabel,
            $receivedDate,
            $cleanAmount,
            $cashAccount,
            $actor,
            $sp2dNumber,
            $notes,
            $bopIncomeAccount,
        ): BopGrantReceipt {
            do {
                $receiptCode = $this->sequence->nextCode('BOP', (string) $fiscalYear, 4);
            } while (BopGrantReceipt::query()->where('receipt_code', $receiptCode)->exists());

            $grant = BopGrantReceipt::query()->create([
                'receipt_code' => $receiptCode,
                'academic_year_id' => $academicYear->id,
                'fiscal_year' => $fiscalYear,
                'stage_label' => trim($stageLabel),
                'received_date' => $receivedDate,
                'amount' => $cleanAmount,
                'cash_account_id' => $cashAccount->id,
                'sp2d_or_reference_number' => $sp2dNumber !== null && trim($sp2dNumber) !== '' ? trim($sp2dNumber) : null,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'recorded_by' => $actor->id,
            ]);

            $entry = $this->journal->post(
                entryDate: $receivedDate,
                referenceType: 'penerimaan_bop',
                description: "Penerimaan Dana BOP Kesetaraan TA {$fiscalYear} ({$stageLabel}) — {$receiptCode}",
                lines: [
                    [
                        'account_id' => $cashAccount->id,
                        'debit' => $cleanAmount,
                        'credit' => 0.0,
                        'memo' => "Pencairan BOP {$stageLabel} ({$receiptCode})",
                    ],
                    [
                        'account_id' => $bopIncomeAccount->id,
                        'debit' => 0.0,
                        'credit' => $cleanAmount,
                        'memo' => "Penghasilan Bantuan Pemerintah Terikat BOP TA {$fiscalYear}",
                    ],
                ],
                actor: $actor,
                academicYearId: $academicYear->id,
                sourceType: BopGrantReceipt::class,
                sourceId: $grant->id,
            );

            $grant->update(['journal_entry_id' => $entry->id]);

            return $grant->fresh(['cashAccount', 'journalEntry']);
        });
    }

    public function recordGeneralReceipt(
        FinanceAccount $cashAccount,
        FinanceAccount $creditAccount,
        string $entryDate,
        float $amount,
        string $description,
        User $actor,
        ?int $academicYearId = null,
    ): JournalEntry {
        $cleanAmount = round($amount, 2);
        if ($cleanAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal penerimaan kas harus lebih besar dari Rp 0.',
            ]);
        }

        if (! $cashAccount->is_cash_account || $cashAccount->is_bop_cash) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Pilih akun Kas/Bank Operasional non-BOP untuk penerimaan umum/donasi.',
            ]);
        }

        return $this->journal->post(
            entryDate: $entryDate,
            referenceType: 'kas_umum',
            description: trim($description),
            lines: [
                [
                    'account_id' => $cashAccount->id,
                    'debit' => $cleanAmount,
                    'credit' => 0.0,
                    'memo' => trim($description),
                ],
                [
                    'account_id' => $creditAccount->id,
                    'debit' => 0.0,
                    'credit' => $cleanAmount,
                    'memo' => trim($description),
                ],
            ],
            actor: $actor,
            academicYearId: $academicYearId,
        );
    }
}

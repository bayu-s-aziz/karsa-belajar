<?php

namespace App\Actions\Finance;

use App\Models\BopBudgetItem;
use App\Models\BopExpenditure;
use App\Models\FinanceAccount;
use App\Models\User;
use App\Services\PrivateDocumentService;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordBopExpenditureAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
        private readonly SequenceGeneratorService $sequence,
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    public function execute(
        BopBudgetItem $budgetItem,
        FinanceAccount $cashAccount,
        string $expenditureDate,
        string $recipientName,
        string $description,
        float $amount,
        string $paymentMethod,
        User $actor,
        ?UploadedFile $proofFile = null,
        ?string $rawProofContent = null,
        ?string $rawProofFilename = null,
        ?string $rawProofMime = null,
    ): BopExpenditure {
        $cleanAmount = round($amount, 2);
        if ($cleanAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal realisasi belanja BOP harus lebih besar dari Rp 0.',
            ]);
        }

        if (! $cashAccount->is_cash_account || ! $cashAccount->is_bop_cash) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Belanja BOP Kesetaraan wajib dibayarkan dari Rekening Bank Khusus Dana BOP (1103).',
            ]);
        }

        return DB::transaction(function () use (
            $budgetItem,
            $cashAccount,
            $expenditureDate,
            $recipientName,
            $description,
            $cleanAmount,
            $paymentMethod,
            $actor,
            $proofFile,
            $rawProofContent,
            $rawProofFilename,
            $rawProofMime,
        ): BopExpenditure {
            $lockedBudget = BopBudgetItem::query()
                ->with('expenseAccount')
                ->lockForUpdate()
                ->findOrFail($budgetItem->id);

            $remainingPagu = $lockedBudget->remainingBudget();
            if ($cleanAmount > $remainingPagu) {
                $remLabel = 'Rp '.number_format($remainingPagu, 0, ',', '.');
                throw ValidationException::withMessages([
                    'amount' => "Belanja ditolak (anti-overbudget RKAS): nominal melebihi sisa pagu pos {$lockedBudget->component_code} — {$lockedBudget->component_name} (sisa pagu {$remLabel}).",
                ]);
            }

            $yearPart = (string) $lockedBudget->fiscal_year;
            do {
                $voucherNumber = $this->sequence->nextCode('SPJ', $yearPart, 4);
            } while (BopExpenditure::query()->where('voucher_number', $voucherNumber)->exists());

            $expenditure = BopExpenditure::query()->create([
                'voucher_number' => $voucherNumber,
                'bop_budget_item_id' => $lockedBudget->id,
                'cash_account_id' => $cashAccount->id,
                'expenditure_date' => $expenditureDate,
                'recipient_name' => trim($recipientName),
                'description' => trim($description),
                'amount' => $cleanAmount,
                'payment_method' => $paymentMethod,
                'status' => 'sah',
                'recorded_by' => $actor->id,
            ]);

            if ($proofFile) {
                $doc = $this->privateDocuments->storeUploadedFile(
                    file: $proofFile,
                    category: 'nota_bop',
                    owner: $expenditure,
                    uploader: $actor,
                );
                $expenditure->update(['proof_document_id' => $doc->id]);
            } elseif ($rawProofContent !== null && $rawProofFilename !== null) {
                $doc = $this->privateDocuments->storeRawContent(
                    binaryContent: $rawProofContent,
                    originalName: $rawProofFilename,
                    mimeType: $rawProofMime ?? 'application/pdf',
                    category: 'nota_bop',
                    owner: $expenditure,
                    uploader: $actor,
                );
                $expenditure->update(['proof_document_id' => $doc->id]);
            }

            // Posting jurnal otomatis menegakkan validasi anti-saldo negatif pada Rekening Kas BOP (1103)
            $entry = $this->journal->post(
                entryDate: $expenditureDate,
                referenceType: 'belanja_bop',
                description: "Realisasi BOP {$voucherNumber} [{$lockedBudget->component_code}] — ".trim($description),
                lines: [
                    [
                        'account_id' => $lockedBudget->expense_account_id,
                        'debit' => $cleanAmount,
                        'credit' => 0.0,
                        'memo' => "{$lockedBudget->component_name} — {$recipientName}",
                    ],
                    [
                        'account_id' => $cashAccount->id,
                        'debit' => 0.0,
                        'credit' => $cleanAmount,
                        'memo' => "Pengeluaran kas BOP {$voucherNumber} ({$paymentMethod})",
                    ],
                ],
                actor: $actor,
                academicYearId: $lockedBudget->academic_year_id,
                sourceType: BopExpenditure::class,
                sourceId: $expenditure->id,
            );

            $lockedBudget->update([
                'realized_amount' => round((float) $lockedBudget->realized_amount + $cleanAmount, 2),
            ]);

            $expenditure->update(['journal_entry_id' => $entry->id]);

            return $expenditure->fresh(['budgetItem', 'cashAccount', 'proofDocument', 'journalEntry']);
        });
    }
}

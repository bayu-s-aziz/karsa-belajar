<?php

namespace App\Actions\Finance;

use App\Models\BopBudgetItem;
use App\Models\BopExpenditure;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReverseBopExpenditureAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
    ) {}

    public function execute(BopExpenditure $expenditure, string $reason, User $actor): BopExpenditure
    {
        return DB::transaction(function () use ($expenditure, $reason, $actor): BopExpenditure {
            $lockedExp = BopExpenditure::query()
                ->with('journalEntry')
                ->lockForUpdate()
                ->findOrFail($expenditure->id);

            if ($lockedExp->status !== 'sah') {
                throw ValidationException::withMessages([
                    'reversal_reason' => 'Realisasi belanja BOP ini sudah dibatalkan sebelumnya.',
                ]);
            }

            $lockedBudget = BopBudgetItem::query()
                ->lockForUpdate()
                ->findOrFail($lockedExp->bop_budget_item_id);

            if ($lockedExp->journalEntry) {
                $this->journal->reverse($lockedExp->journalEntry, $reason, $actor);
            }

            $lockedBudget->update([
                'realized_amount' => round(max(0.0, (float) $lockedBudget->realized_amount - (float) $lockedExp->amount), 2),
            ]);

            $lockedExp->update([
                'status' => 'dibatalkan',
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => trim($reason),
            ]);

            return $lockedExp->fresh(['budgetItem']);
        });
    }
}

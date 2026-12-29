<?php

namespace App\Services;

use App\Models\FinanceAccount;
use App\Models\JournalLine;

class BkuLedgerQueryService
{
    /**
     * @return array{
     *     opening_balance: float,
     *     total_receipts: float,
     *     total_disbursements: float,
     *     closing_balance: float,
     *     rows: list<array{
     *         id: int,
     *         entry_date: string,
     *         entry_number: string,
     *         account_code: string,
     *         account_name: string,
     *         reference_type: string,
     *         description: string,
     *         debit: float,
     *         credit: float,
     *         running_balance: float,
     *         status: string
     *     }>
     * }
     */
    public function buildBku(string $fromDate, string $toDate, ?int $cashAccountId = null, bool $bopOnly = false): array
    {
        $cashAccountIds = FinanceAccount::query()
            ->where('is_cash_account', true)
            ->when($bopOnly, fn ($q) => $q->where('is_bop_cash', true))
            ->when($cashAccountId !== null && $cashAccountId > 0, fn ($q) => $q->where('id', $cashAccountId))
            ->pluck('id')
            ->all();

        if ($cashAccountIds === []) {
            return [
                'opening_balance' => 0.0,
                'total_receipts' => 0.0,
                'total_disbursements' => 0.0,
                'closing_balance' => 0.0,
                'rows' => [],
            ];
        }

        $priorAgg = JournalLine::query()
            ->whereIn('finance_account_id', $cashAccountIds)
            ->whereHas('journalEntry', fn ($q) => $q->where('entry_date', '<', $fromDate))
            ->selectRaw('COALESCE(SUM(debit), 0) as sum_debit, COALESCE(SUM(credit), 0) as sum_credit')
            ->first();

        $openingBalance = round((float) ($priorAgg?->sum_debit ?? 0) - (float) ($priorAgg?->sum_credit ?? 0), 2);

        $periodLines = JournalLine::query()
            ->whereIn('finance_account_id', $cashAccountIds)
            ->whereHas('journalEntry', fn ($q) => $q->whereBetween('entry_date', [$fromDate, $toDate]))
            ->with(['journalEntry', 'account:id,code,name'])
            ->get()
            ->sortBy(static fn (JournalLine $line): string => sprintf(
                '%s-%010d-%010d',
                $line->journalEntry?->entry_date?->toDateString() ?? '',
                $line->journal_entry_id,
                $line->id,
            ))
            ->values();

        $running = $openingBalance;
        $totalReceipts = 0.0;
        $totalDisbursements = 0.0;
        $rows = [];

        foreach ($periodLines as $line) {
            $debit = round((float) $line->debit, 2);
            $credit = round((float) $line->credit, 2);
            $running = round($running + $debit - $credit, 2);
            $totalReceipts = round($totalReceipts + $debit, 2);
            $totalDisbursements = round($totalDisbursements + $credit, 2);

            $rows[] = [
                'id' => $line->id,
                'entry_date' => $line->journalEntry?->entry_date?->toDateString() ?? '-',
                'entry_number' => $line->journalEntry?->entry_number ?? '-',
                'account_code' => $line->account?->code ?? '-',
                'account_name' => $line->account?->name ?? '-',
                'reference_type' => $line->journalEntry?->reference_type ?? '-',
                'description' => $line->memo ?: ($line->journalEntry?->description ?? '-'),
                'debit' => $debit,
                'credit' => $credit,
                'running_balance' => $running,
                'status' => $line->journalEntry?->status ?? 'diposting',
            ];
        }

        return [
            'opening_balance' => $openingBalance,
            'total_receipts' => $totalReceipts,
            'total_disbursements' => $totalDisbursements,
            'closing_balance' => $running,
            'rows' => $rows,
        ];
    }
}

<?php

namespace App\Actions\Finance;

use App\Models\FinanceAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostBalancedJournalAction
{
    public function __construct(
        private readonly SequenceGeneratorService $sequence,
    ) {}

    /**
     * @param  list<array{account_id: int, debit: float|int, credit: float|int, memo?: ?string}>  $lines
     */
    public function post(
        string $entryDate,
        string $referenceType,
        string $description,
        array $lines,
        ?User $actor = null,
        ?int $academicYearId = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?int $reversesEntryId = null,
    ): JournalEntry {
        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'journal' => 'Jurnal akuntansi berpasangan minimal harus memiliki 2 baris (Debit dan Kredit).',
            ]);
        }

        $totalDebitCents = 0;
        $totalCreditCents = 0;
        $normalizedLines = [];

        foreach ($lines as $line) {
            $debit = round((float) $line['debit'], 2);
            $credit = round((float) $line['credit'], 2);

            if ($debit < 0.0 || $credit < 0.0 || ($debit === 0.0 && $credit === 0.0)) {
                throw ValidationException::withMessages([
                    'journal' => 'Nominal baris jurnal harus bernilai positif pada sisi Debit atau Kredit.',
                ]);
            }

            if ($debit > 0.0 && $credit > 0.0) {
                throw ValidationException::withMessages([
                    'journal' => 'Satu baris jurnal tidak boleh mengisi Debit dan Kredit secara bersamaan.',
                ]);
            }

            $totalDebitCents += (int) round($debit * 100);
            $totalCreditCents += (int) round($credit * 100);

            $normalizedLines[] = [
                'account_id' => (int) $line['account_id'],
                'debit' => $debit,
                'credit' => $credit,
                'memo' => isset($line['memo']) ? trim((string) $line['memo']) : null,
            ];
        }

        if ($totalDebitCents <= 0 || $totalDebitCents !== $totalCreditCents) {
            throw ValidationException::withMessages([
                'journal' => 'Jurnal tidak seimbang: total Debit wajib sama persis dengan total Kredit.',
            ]);
        }

        $totalAmount = round($totalDebitCents / 100, 2);

        return DB::transaction(function () use (
            $entryDate,
            $referenceType,
            $description,
            $normalizedLines,
            $totalAmount,
            $actor,
            $academicYearId,
            $sourceType,
            $sourceId,
            $reversesEntryId,
        ): JournalEntry {
            $accountIds = array_values(array_unique(array_column($normalizedLines, 'account_id')));
            sort($accountIds);

            $accounts = FinanceAccount::query()
                ->whereIn('id', $accountIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($accounts->count() !== count($accountIds)) {
                throw ValidationException::withMessages([
                    'journal' => 'Terdapat akun bagan akuntansi yang tidak ditemukan.',
                ]);
            }

            /** @var array<int, float> $deltaByAccount */
            $deltaByAccount = [];
            foreach ($normalizedLines as $line) {
                /** @var FinanceAccount $acc */
                $acc = $accounts->get($line['account_id']);
                $delta = $acc->normal_balance === 'debit'
                    ? ($line['debit'] - $line['credit'])
                    : ($line['credit'] - $line['debit']);

                $deltaByAccount[$acc->id] = round(($deltaByAccount[$acc->id] ?? 0.0) + $delta, 2);
            }

            foreach ($deltaByAccount as $accountId => $delta) {
                /** @var FinanceAccount $acc */
                $acc = $accounts->get($accountId);
                $nextBalance = round((float) $acc->current_balance + $delta, 2);

                if ($acc->category === 'aset' && $nextBalance < 0.0) {
                    $availableLabel = 'Rp '.number_format((float) $acc->current_balance, 0, ',', '.');
                    throw ValidationException::withMessages([
                        'amount' => "Transaksi ditolak (anti-saldo negatif): saldo akun {$acc->code} — {$acc->name} tidak mencukupi (tersedia {$availableLabel}).",
                    ]);
                }
            }

            $periodKey = date('Ym', strtotime($entryDate));
            do {
                $entryNumber = $this->sequence->nextCode('JRN', $periodKey, 4);
            } while (JournalEntry::query()->where('entry_number', $entryNumber)->exists());

            $entry = JournalEntry::query()->create([
                'entry_number' => $entryNumber,
                'academic_year_id' => $academicYearId,
                'entry_date' => $entryDate,
                'reference_type' => $referenceType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => trim($description),
                'total_debit' => $totalAmount,
                'total_credit' => $totalAmount,
                'status' => 'diposting',
                'reverses_entry_id' => $reversesEntryId,
                'created_by' => $actor?->id,
            ]);

            foreach ($normalizedLines as $line) {
                JournalLine::query()->create([
                    'journal_entry_id' => $entry->id,
                    'finance_account_id' => $line['account_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'memo' => $line['memo'],
                ]);
            }

            foreach ($deltaByAccount as $accountId => $delta) {
                /** @var FinanceAccount $acc */
                $acc = $accounts->get($accountId);
                $acc->update([
                    'current_balance' => round((float) $acc->current_balance + $delta, 2),
                ]);
            }

            return $entry->fresh(['lines.account']);
        });
    }

    public function reverse(
        JournalEntry $original,
        string $reason,
        User $actor,
        ?string $reversalDate = null,
    ): JournalEntry {
        return DB::transaction(function () use ($original, $reason, $actor, $reversalDate): JournalEntry {
            $locked = JournalEntry::query()
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($original->id);

            if ($locked->status === 'dibatalkan' || $locked->reversed_by_entry_id !== null) {
                throw ValidationException::withMessages([
                    'reversal_reason' => "Jurnal {$locked->entry_number} sudah pernah dibatalkan sebelumnya.",
                ]);
            }

            $swappedLines = $locked->lines->map(static fn (JournalLine $line): array => [
                'account_id' => $line->finance_account_id,
                'debit' => (float) $line->credit,
                'credit' => (float) $line->debit,
                'memo' => 'Pembalik: '.($line->memo ?: $locked->description),
            ])->all();

            $reversal = $this->post(
                entryDate: $reversalDate ?: now()->toDateString(),
                referenceType: 'pembalik',
                description: "Jurnal Pembalik {$locked->entry_number} — ".trim($reason),
                lines: $swappedLines,
                actor: $actor,
                academicYearId: $locked->academic_year_id,
                sourceType: $locked->source_type,
                sourceId: $locked->source_id,
                reversesEntryId: $locked->id,
            );

            $locked->update([
                'status' => 'dibatalkan',
                'reversed_by_entry_id' => $reversal->id,
                'reversal_reason' => trim($reason),
            ]);

            return $reversal;
        });
    }
}

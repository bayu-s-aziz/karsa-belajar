<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class BopExpenditure extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'voucher_number',
        'bop_budget_item_id',
        'cash_account_id',
        'expenditure_date',
        'recipient_name',
        'description',
        'amount',
        'payment_method',
        'status',
        'proof_document_id',
        'journal_entry_id',
        'recorded_by',
        'reversed_by',
        'reversed_at',
        'reversal_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expenditure_date' => 'date',
            'amount' => 'decimal:2',
            'reversed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('belanja_bop')
            ->logOnly(['voucher_number', 'bop_budget_item_id', 'amount', 'status', 'reversal_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Belanja BOP {$this->voucher_number} ({$event})");
    }

    /**
     * @return BelongsTo<BopBudgetItem, $this>
     */
    public function budgetItem(): BelongsTo
    {
        return $this->belongsTo(BopBudgetItem::class, 'bop_budget_item_id');
    }

    /**
     * @return BelongsTo<FinanceAccount, $this>
     */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'cash_account_id');
    }

    /**
     * @return BelongsTo<PrivateDocument, $this>
     */
    public function proofDocument(): BelongsTo
    {
        return $this->belongsTo(PrivateDocument::class, 'proof_document_id');
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }
}

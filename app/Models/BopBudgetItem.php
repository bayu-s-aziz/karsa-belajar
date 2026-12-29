<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class BopBudgetItem extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'fiscal_year',
        'component_code',
        'juknis_category',
        'component_name',
        'expense_account_id',
        'unit_label',
        'allocated_amount',
        'realized_amount',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'allocated_amount' => 'decimal:2',
            'realized_amount' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('rkas_bop')
            ->logOnly(['fiscal_year', 'component_code', 'component_name', 'allocated_amount', 'realized_amount'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Pos RKAS BOP {$this->component_code} ({$event})");
    }

    public function remainingBudget(): float
    {
        return round(max(0.0, (float) $this->allocated_amount - (float) $this->realized_amount), 2);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<FinanceAccount, $this>
     */
    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'expense_account_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<BopExpenditure, $this>
     */
    public function expenditures(): HasMany
    {
        return $this->hasMany(BopExpenditure::class);
    }
}

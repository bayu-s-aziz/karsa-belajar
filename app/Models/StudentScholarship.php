<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class StudentScholarship extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scholarship_code',
        'student_id',
        'academic_year_id',
        'fee_component_id',
        'aid_category',
        'public_friendly_label',
        'discount_type',
        'discount_value',
        'status',
        'submission_notes',
        'proposed_by',
        'approved_by',
        'approved_at',
        'approval_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('beasiswa_wb')
            ->logOnly(['scholarship_code', 'student_id', 'discount_type', 'discount_value', 'status', 'approved_by'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Beasiswa {$this->scholarship_code} ({$event})");
    }

    public function calculateDiscount(float $grossAmount): float
    {
        if ($grossAmount <= 0.0) {
            return 0.0;
        }

        $discount = match ($this->discount_type) {
            'pembebasan_penuh' => $grossAmount,
            'persentase' => round($grossAmount * min(100.0, max(0.0, (float) $this->discount_value)) / 100.0, 2),
            'nominal_tetap' => min($grossAmount, max(0.0, (float) $this->discount_value)),
            default => 0.0,
        };

        return round(min($grossAmount, max(0.0, $discount)), 2);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<FeeComponent, $this>
     */
    public function feeComponent(): BelongsTo
    {
        return $this->belongsTo(FeeComponent::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

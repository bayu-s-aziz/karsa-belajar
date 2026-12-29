<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class FeeComponent extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'education_program_id',
        'category',
        'billing_frequency',
        'default_amount',
        'is_mandatory',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('komponen_biaya')
            ->logOnly(['code', 'name', 'default_amount', 'billing_frequency', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Komponen biaya {$this->code} ({$event})");
    }

    /**
     * @return BelongsTo<EducationProgram, $this>
     */
    public function educationProgram(): BelongsTo
    {
        return $this->belongsTo(EducationProgram::class);
    }
}

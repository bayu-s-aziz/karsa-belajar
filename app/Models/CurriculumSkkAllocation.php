<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CurriculumSkkAllocation extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'program_level_id',
        'subject_id',
        'skk_target',
        'recommended_face_to_face_hours',
        'recommended_tutorial_hours',
        'recommended_independent_hours',
        'learning_outcomes_summary',
        'is_mandatory',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skk_target' => 'integer',
            'recommended_face_to_face_hours' => 'decimal:1',
            'recommended_tutorial_hours' => 'decimal:1',
            'recommended_independent_hours' => 'decimal:1',
            'is_mandatory' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('kurikulum_skk')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Pemetaan SKK kurikulum #{$this->id} ({$event})");
    }

    /**
     * @return BelongsTo<ProgramLevel, $this>
     */
    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}

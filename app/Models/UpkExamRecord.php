<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class UpkExamRecord extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'student_id',
        'subject_id',
        'exam_number',
        'written_score',
        'practical_score',
        'final_upk_score',
        'is_passed',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'written_score' => 'decimal:2',
            'practical_score' => 'decimal:2',
            'final_upk_score' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('ujian_upk')
            ->logOnly(['exam_number', 'written_score', 'practical_score', 'final_upk_score', 'is_passed'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Nilai UPK WB #{$this->student_id} ({$event})");
    }

    public static function computeFinalUpkScore(?float $written, ?float $practical): float
    {
        $w = $written ?? 0.0;

        if ($practical !== null) {
            return round(($w * 0.60) + ($practical * 0.40), 2);
        }

        return round($w, 2);
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

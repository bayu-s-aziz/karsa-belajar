<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SubjectAssessment extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'teaching_assignment_id',
        'student_id',
        'formative_score',
        'summative_score',
        'practical_score',
        'final_score',
        'predicate',
        'minimum_mastery_target',
        'is_skk_achieved',
        'skk_earned',
        'competency_description',
        'is_locked',
        'assessed_by',
        'assessed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'formative_score' => 'decimal:2',
            'summative_score' => 'decimal:2',
            'practical_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'minimum_mastery_target' => 'decimal:2',
            'is_skk_achieved' => 'boolean',
            'skk_earned' => 'integer',
            'is_locked' => 'boolean',
            'assessed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('penilaian_mapel')
            ->logOnly(['formative_score', 'summative_score', 'practical_score', 'final_score', 'predicate', 'is_skk_achieved', 'skk_earned', 'is_locked'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Nilai mata pelajaran WB #{$this->student_id} ({$event})");
    }

    public static function computeFinalScore(?float $formative, ?float $summative, ?float $practical): float
    {
        $f = $formative ?? 0.0;
        $s = $summative ?? 0.0;

        if ($practical !== null) {
            return round(($f * 0.30) + ($s * 0.30) + ($practical * 0.40), 2);
        }

        return round(($f * 0.40) + ($s * 0.60), 2);
    }

    public static function determinePredicate(float $finalScore): string
    {
        return match (true) {
            $finalScore >= 86.0 => 'A',
            $finalScore >= 76.0 => 'B',
            $finalScore >= 66.0 => 'C',
            default => 'D',
        };
    }

    public static function generateCompetencyDescription(
        string $subjectName,
        string $predicate,
        ?string $cpSummary = null,
    ): string {
        $topicFocus = $cpSummary !== null && trim($cpSummary) !== ''
            ? rtrim(trim($cpSummary), '.')
            : "kompetensi inti pada mata pelajaran {$subjectName}";

        return match ($predicate) {
            'A' => "Menunjukkan penguasaan sangat baik dan kemandirian tinggi dalam {$topicFocus}.",
            'B' => "Menunjukkan penguasaan baik serta konsistensi belajar dalam {$topicFocus}.",
            'C' => "Menunjukkan penguasaan cukup memadai dalam {$topicFocus}, perlu latihan mandiri lanjutan untuk penguatan.",
            default => "Perlu bimbingan intensif dan pendampingan tutorial ulang agar menuntaskan {$topicFocus}.",
        };
    }

    /**
     * @return BelongsTo<TeachingAssignment, $this>
     */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}

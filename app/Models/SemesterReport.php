<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class SemesterReport extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'semester_id',
        'study_group_id',
        'program_level_id',
        'report_number',
        'average_score',
        'total_skk_load',
        'total_skk_earned',
        'cumulative_skk_earned',
        'present_days',
        'excused_days',
        'sick_days',
        'absent_days',
        'homeroom_notes',
        'promotion_decision',
        'status',
        'issued_date',
        'published_by',
        'published_at',
        'document_verification_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'average_score' => 'decimal:2',
            'total_skk_load' => 'integer',
            'total_skk_earned' => 'integer',
            'cumulative_skk_earned' => 'integer',
            'present_days' => 'integer',
            'excused_days' => 'integer',
            'sick_days' => 'integer',
            'absent_days' => 'integer',
            'issued_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('erapor')
            ->logOnly(['report_number', 'average_score', 'total_skk_earned', 'promotion_decision', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "e-Rapor {$this->report_number} ({$event})");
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
     * @return BelongsTo<Semester, $this>
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    /**
     * @return BelongsTo<ProgramLevel, $this>
     */
    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return BelongsTo<DocumentVerification, $this>
     */
    public function verification(): BelongsTo
    {
        return $this->belongsTo(DocumentVerification::class, 'document_verification_id');
    }
}

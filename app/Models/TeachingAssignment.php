<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class TeachingAssignment extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'semester_id',
        'study_group_id',
        'subject_id',
        'tutor_id',
        'skk_weight',
        'planned_weekly_hours',
        'learning_mode',
        'notes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skk_weight' => 'integer',
            'planned_weekly_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('penugasan_tutor')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Penugasan mengajar #{$this->id} ({$event})");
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
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class);
    }

    /**
     * @return HasMany<ClassSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    /**
     * @return HasMany<TeachingJournal, $this>
     */
    public function journals(): HasMany
    {
        return $this->hasMany(TeachingJournal::class);
    }

    /**
     * @return HasMany<LearningModule, $this>
     */
    public function learningModules(): HasMany
    {
        return $this->hasMany(LearningModule::class);
    }

    /**
     * @return HasMany<LearningAssignment, $this>
     */
    public function learningAssignments(): HasMany
    {
        return $this->hasMany(LearningAssignment::class);
    }

    /**
     * @return HasMany<SubjectAssessment, $this>
     */
    public function subjectAssessments(): HasMany
    {
        return $this->hasMany(SubjectAssessment::class);
    }
}

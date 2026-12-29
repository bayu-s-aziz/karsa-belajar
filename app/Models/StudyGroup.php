<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class StudyGroup extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'education_program_id',
        'program_level_id',
        'homeroom_tutor_id',
        'code',
        'name',
        'default_learning_mode',
        'capacity',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('rombel')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Rombel {$this->name} ({$event})");
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return BelongsTo<EducationProgram, $this>
     */
    public function educationProgram(): BelongsTo
    {
        return $this->belongsTo(EducationProgram::class);
    }

    /**
     * @return BelongsTo<ProgramLevel, $this>
     */
    public function programLevel(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class);
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function homeroomTutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'homeroom_tutor_id');
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function activeStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'current_study_group_id')->where('status', 'aktif');
    }

    /**
     * @return HasMany<StudyGroupEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudyGroupEnrollment::class);
    }

    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }
}

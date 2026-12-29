<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class GraduationRecord extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'academic_year_id',
        'student_id',
        'education_program_id',
        'final_study_group_id',
        'skl_number',
        'exam_participant_number',
        'report_average_score',
        'upk_average_score',
        'final_graduation_score',
        'total_skk_earned',
        'skk_target_required',
        'decision',
        'graduation_date',
        'plenary_meeting_date',
        'diploma_serial_number',
        'diploma_issued_date',
        'notes',
        'decided_by',
        'document_verification_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'report_average_score' => 'decimal:2',
            'upk_average_score' => 'decimal:2',
            'final_graduation_score' => 'decimal:2',
            'total_skk_earned' => 'integer',
            'skk_target_required' => 'integer',
            'graduation_date' => 'date',
            'plenary_meeting_date' => 'date',
            'diploma_issued_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('kelulusan_skl')
            ->logOnly(['skl_number', 'final_graduation_score', 'decision', 'diploma_serial_number'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Kelulusan & SKL {$this->skl_number} ({$event})");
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
     * @return BelongsTo<EducationProgram, $this>
     */
    public function educationProgram(): BelongsTo
    {
        return $this->belongsTo(EducationProgram::class);
    }

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function finalStudyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'final_study_group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<DocumentVerification, $this>
     */
    public function verification(): BelongsTo
    {
        return $this->belongsTo(DocumentVerification::class, 'document_verification_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentStatusHistory extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'previous_status',
        'new_status',
        'from_study_group_id',
        'to_study_group_id',
        'effective_date',
        'reference_number',
        'reason',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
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
     * @return BelongsTo<StudyGroup, $this>
     */
    public function fromStudyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'from_study_group_id');
    }

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function toStudyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'to_study_group_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

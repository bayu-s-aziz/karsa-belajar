<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramLevel extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'education_program_id',
        'code',
        'name',
        'phase_code',
        'grade_equivalent',
        'min_skk_required',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grade_equivalent' => 'integer',
            'min_skk_required' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<EducationProgram, $this>
     */
    public function educationProgram(): BelongsTo
    {
        return $this->belongsTo(EducationProgram::class);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'current_program_level_id');
    }

    /**
     * @return HasMany<CurriculumSkkAllocation, $this>
     */
    public function skkAllocations(): HasMany
    {
        return $this->hasMany(CurriculumSkkAllocation::class);
    }

    /**
     * @return HasMany<StudyGroup, $this>
     */
    public function studyGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class);
    }
}

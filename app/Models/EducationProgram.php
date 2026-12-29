<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class EducationProgram extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'slug',
        'name',
        'equivalency_label',
        'category',
        'target_age_description',
        'learning_modes_json',
        'duration_description',
        'total_skk_target',
        'requirements_json',
        'curriculum_highlights_json',
        'summary',
        'body_html',
        'cover_public_path',
        'is_active',
        'is_accepting_ppdb',
        'sort_order',
        'meta_title',
        'meta_description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'learning_modes_json' => 'array',
            'requirements_json' => 'array',
            'curriculum_highlights_json' => 'array',
            'total_skk_target' => 'integer',
            'is_active' => 'boolean',
            'is_accepting_ppdb' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('program_pendidikan')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Program pendidikan {$this->name} ({$event})");
    }

    /**
     * @return HasMany<ProgramLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(ProgramLevel::class);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * @return HasMany<StudyGroup, $this>
     */
    public function studyGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class);
    }

    /**
     * @return HasMany<Subject, $this>
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<PpdbApplication, $this>
     */
    public function ppdbApplications(): HasMany
    {
        return $this->hasMany(PpdbApplication::class);
    }
}

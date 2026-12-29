<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Tutor extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'employee_number',
        'nuptk',
        'nik',
        'full_name',
        'front_title',
        'back_title',
        'gender',
        'birth_place',
        'birth_date',
        'phone',
        'email',
        'address',
        'highest_education',
        'major',
        'university',
        'is_certified',
        'certification_number',
        'specialization',
        'employment_status',
        'honorarium_rate_per_hour',
        'joined_at',
        'is_active',
        'show_on_public_web',
        'public_bio',
        'photo_public_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'joined_at' => 'date',
            'is_certified' => 'boolean',
            'is_active' => 'boolean',
            'show_on_public_web' => 'boolean',
            'honorarium_rate_per_hour' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tutor')
            ->logOnly(['full_name', 'specialization', 'employment_status', 'is_active', 'show_on_public_web'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Data tutor {$this->full_name} ({$event})");
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<StudyGroup, $this>
     */
    public function homeroomStudyGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'homeroom_tutor_id');
    }

    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /**
     * @return HasMany<OfficialLetter, $this>
     */
    public function officialLetters(): HasMany
    {
        return $this->hasMany(OfficialLetter::class, 'recipient_tutor_id');
    }

    public function displayName(): string
    {
        $parts = array_filter([
            $this->front_title,
            $this->full_name,
        ]);

        $name = implode(' ', $parts);

        return $this->back_title ? "{$name}, {$this->back_title}" : $name;
    }
}

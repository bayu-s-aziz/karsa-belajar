<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Student extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nis_local',
        'nisn',
        'nik',
        'kk_number',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'religion',
        'marital_status',
        'occupation',
        'phone',
        'email',
        'address',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'education_program_id',
        'current_program_level_id',
        'enrolled_academic_year_id',
        'entry_date',
        'entry_type',
        'preferred_learning_mode',
        'dapodik_sync_status',
        'status',
        'graduation_date',
        'diploma_serial_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'entry_date' => 'date',
            'graduation_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('warga_belajar')
            ->logOnly(['nis_local', 'full_name', 'education_program_id', 'current_program_level_id', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Buku induk WB {$this->full_name} ({$event})");
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
    public function currentProgramLevel(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class, 'current_program_level_id');
    }

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function enrolledAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'enrolled_academic_year_id');
    }

    /**
     * @return HasMany<StudentGuardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }
}

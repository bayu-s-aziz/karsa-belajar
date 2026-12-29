<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class PpdbApplication extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'registration_number',
        'ppdb_wave_id',
        'education_program_id',
        'target_program_level_id',
        'entry_channel',
        'applicant_type',
        'full_name',
        'nik',
        'kk_number',
        'nisn',
        'gender',
        'birth_place',
        'birth_date',
        'religion',
        'marital_status',
        'occupation',
        'phone',
        'email',
        'address',
        'rt_rw',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'previous_school_name',
        'previous_school_npsn',
        'last_education_completed',
        'leave_year',
        'drop_out_reason',
        'preferred_learning_mode',
        'father_name',
        'mother_name',
        'guardian_name',
        'guardian_relationship',
        'guardian_nik',
        'guardian_phone',
        'guardian_occupation',
        'economic_condition',
        'status',
        'revision_notes',
        'rejection_reason',
        'verified_by',
        'verified_at',
        'assigned_program_level_id',
        'assigned_study_group_id',
        'converted_student_id',
        'created_by',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'leave_year' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('ppdb')
            ->logOnly([
                'registration_number',
                'full_name',
                'education_program_id',
                'status',
                'revision_notes',
                'rejection_reason',
                'assigned_program_level_id',
                'assigned_study_group_id',
                'converted_student_id',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Pendaftaran PPDB {$this->registration_number} - {$this->full_name} ({$event})");
    }

    /**
     * @return BelongsTo<PpdbWave, $this>
     */
    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'ppdb_wave_id');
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
    public function targetProgramLevel(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class, 'target_program_level_id');
    }

    /**
     * @return BelongsTo<ProgramLevel, $this>
     */
    public function assignedProgramLevel(): BelongsTo
    {
        return $this->belongsTo(ProgramLevel::class, 'assigned_program_level_id');
    }

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function assignedStudyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'assigned_study_group_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return MorphMany<PrivateDocument, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(PrivateDocument::class, 'documentable')->orderBy('category');
    }

    /**
     * @return MorphOne<DocumentVerification, $this>
     */
    public function verificationRecord(): MorphOne
    {
        return $this->morphOne(DocumentVerification::class, 'verifiable');
    }
}

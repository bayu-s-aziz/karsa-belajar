<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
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
        'current_study_group_id',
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
            ->logOnly(['nis_local', 'full_name', 'education_program_id', 'current_program_level_id', 'current_study_group_id', 'status'])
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

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function currentStudyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class, 'current_study_group_id');
    }

    /**
     * @return HasMany<StudyGroupEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(StudyGroupEnrollment::class);
    }

    /**
     * @return HasMany<StudentStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class)->orderByDesc('effective_date')->orderByDesc('id');
    }

    /**
     * @return MorphMany<PrivateDocument, $this>
     */
    public function documents(): MorphMany
    {
        return $this->morphMany(PrivateDocument::class, 'documentable')->orderBy('category');
    }

    /**
     * @return HasOne<PpdbApplication, $this>
     */
    public function ppdbApplication(): HasOne
    {
        return $this->hasOne(PpdbApplication::class, 'converted_student_id');
    }

    /**
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    /**
     * @return HasMany<AssignmentSubmission, $this>
     */
    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    /**
     * @return HasMany<SubjectAssessment, $this>
     */
    public function subjectAssessments(): HasMany
    {
        return $this->hasMany(SubjectAssessment::class);
    }

    /**
     * @return HasMany<SemesterReport, $this>
     */
    public function semesterReports(): HasMany
    {
        return $this->hasMany(SemesterReport::class);
    }

    /**
     * @return HasMany<UpkExamRecord, $this>
     */
    public function upkExamRecords(): HasMany
    {
        return $this->hasMany(UpkExamRecord::class);
    }

    /**
     * @return HasOne<GraduationRecord, $this>
     */
    public function graduationRecord(): HasOne
    {
        return $this->hasOne(GraduationRecord::class);
    }

    /**
     * @return HasMany<StudentScholarship, $this>
     */
    public function scholarships(): HasMany
    {
        return $this->hasMany(StudentScholarship::class);
    }

    /**
     * @return HasMany<StudentInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(StudentInvoice::class);
    }

    /**
     * @return HasMany<StudentPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class);
    }

    /**
     * @return HasMany<OfficialLetter, $this>
     */
    public function officialLetters(): HasMany
    {
        return $this->hasMany(OfficialLetter::class, 'recipient_student_id');
    }

    /**
     * @return HasMany<LetterRequest, $this>
     */
    public function letterRequests(): HasMany
    {
        return $this->hasMany(LetterRequest::class);
    }

    /**
     * @return HasOne<AlumniTracer, $this>
     */
    public function alumniTracer(): HasOne
    {
        return $this->hasOne(AlumniTracer::class);
    }

    public static function maskIdentifier(?string $value): ?string
    {
        if ($value === null || strlen($value) < 8) {
            return $value;
        }

        return substr($value, 0, 6).str_repeat('*', strlen($value) - 8).substr($value, -2);
    }
}

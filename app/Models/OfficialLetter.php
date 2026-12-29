<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class OfficialLetter extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'letter_number',
        'letter_type',
        'academic_year_id',
        'recipient_student_id',
        'recipient_tutor_id',
        'recipient_name',
        'recipient_subtitle',
        'subject',
        'purpose',
        'body_notes',
        'destination_institution',
        'event_or_effective_date',
        'event_time_or_duration',
        'event_location',
        'issued_date',
        'status',
        'revoked_reason',
        'document_verification_id',
        'issued_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_or_effective_date' => 'date',
            'issued_date' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('persuratan_resmi')
            ->logOnly(['letter_number', 'letter_type', 'recipient_name', 'subject', 'status', 'revoked_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Surat Resmi {$this->letter_number} ({$event})");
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
    public function recipientStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'recipient_student_id');
    }

    /**
     * @return BelongsTo<Tutor, $this>
     */
    public function recipientTutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'recipient_tutor_id');
    }

    /**
     * @return BelongsTo<DocumentVerification, $this>
     */
    public function verification(): BelongsTo
    {
        return $this->belongsTo(DocumentVerification::class, 'document_verification_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}

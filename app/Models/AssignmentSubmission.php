<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AssignmentSubmission extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'learning_assignment_id',
        'student_id',
        'answer_text',
        'external_link',
        'attachment_document_id',
        'submitted_at',
        'is_late',
        'status',
        'score',
        'tutor_feedback',
        'graded_by',
        'graded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'is_late' => 'boolean',
            'score' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pengumpulan_tugas')
            ->logOnly(['status', 'score', 'is_late'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Pengumpulan tugas #{$this->id} ({$event})");
    }

    /**
     * @return BelongsTo<LearningAssignment, $this>
     */
    public function learningAssignment(): BelongsTo
    {
        return $this->belongsTo(LearningAssignment::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<PrivateDocument, $this>
     */
    public function attachmentDocument(): BelongsTo
    {
        return $this->belongsTo(PrivateDocument::class, 'attachment_document_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}

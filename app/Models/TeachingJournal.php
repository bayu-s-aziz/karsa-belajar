<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class TeachingJournal extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'teaching_assignment_id',
        'class_schedule_id',
        'meeting_number',
        'session_date',
        'starts_time',
        'ends_time',
        'learning_mode',
        'duration_hours',
        'topic',
        'activity_summary',
        'obstacles_notes',
        'present_count',
        'excused_count',
        'sick_count',
        'absent_count',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_number' => 'integer',
            'session_date' => 'date',
            'duration_hours' => 'decimal:2',
            'present_count' => 'integer',
            'excused_count' => 'integer',
            'sick_count' => 'integer',
            'absent_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('jurnal_mengajar')
            ->logOnly(['meeting_number', 'session_date', 'learning_mode', 'duration_hours', 'topic', 'present_count', 'absent_count'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Jurnal pertemuan #{$this->meeting_number} — {$this->topic} ({$event})");
    }

    /**
     * @return BelongsTo<TeachingAssignment, $this>
     */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /**
     * @return BelongsTo<ClassSchedule, $this>
     */
    public function classSchedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @return HasMany<StudentAttendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class AlumniTracer extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'student_id',
        'graduation_year',
        'activity_status',
        'destination_institution',
        'position_or_major',
        'city',
        'skill_relevance',
        'income_bracket',
        'contact_phone',
        'testimonial_quote',
        'is_featured_testimonial',
        'alumni_testimonial_id',
        'recorded_at',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'graduation_year' => 'integer',
            'is_featured_testimonial' => 'boolean',
            'recorded_at' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tracer_alumni')
            ->logOnly(['student_id', 'activity_status', 'destination_institution', 'position_or_major', 'is_featured_testimonial'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Tracer Study Alumni WB #{$this->student_id} ({$event})");
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<AlumniTestimonial, $this>
     */
    public function testimonial(): BelongsTo
    {
        return $this->belongsTo(AlumniTestimonial::class, 'alumni_testimonial_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

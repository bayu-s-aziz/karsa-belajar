<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendance extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'teaching_journal_id',
        'student_id',
        'status',
        'note',
    ];

    /**
     * @return BelongsTo<TeachingJournal, $this>
     */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(TeachingJournal::class, 'teaching_journal_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

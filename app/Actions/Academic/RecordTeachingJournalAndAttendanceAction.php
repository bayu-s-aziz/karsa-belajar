<?php

namespace App\Actions\Academic;

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordTeachingJournalAndAttendanceAction
{
    /**
     * @param  array{
     *     class_schedule_id?: ?int,
     *     meeting_number?: ?int,
     *     session_date: string,
     *     starts_time?: ?string,
     *     ends_time?: ?string,
     *     learning_mode: string,
     *     duration_hours: float|int|string,
     *     topic: string,
     *     activity_summary: string,
     *     obstacles_notes?: ?string,
     *     attendances: list<array{student_id: int, status: string, note?: ?string}>
     * }  $data
     */
    public function execute(
        TeachingAssignment $assignment,
        User $actor,
        array $data,
        ?TeachingJournal $existing = null,
    ): TeachingJournal {
        return DB::transaction(function () use ($assignment, $actor, $data, $existing): TeachingJournal {
            $validStudentIds = Student::query()
                ->where('current_study_group_id', $assignment->study_group_id)
                ->where('status', 'aktif')
                ->pluck('id')
                ->all();

            // When editing a historical journal, also allow students who already had an attendance row on this journal
            if ($existing) {
                $existingStudentIds = $existing->attendances()->pluck('student_id')->all();
                $validStudentIds = array_values(array_unique(array_merge($validStudentIds, $existingStudentIds)));
            }

            foreach ($data['attendances'] as $row) {
                if (! in_array((int) $row['student_id'], $validStudentIds, true)) {
                    throw ValidationException::withMessages([
                        'attendances' => 'Terdapat Warga Belajar yang bukan anggota aktif rombongan belajar kelas ini.',
                    ]);
                }
            }

            $meetingNumber = ! empty($data['meeting_number'])
                ? (int) $data['meeting_number']
                : ($existing?->meeting_number ?? ((int) TeachingJournal::query()
                    ->where('teaching_assignment_id', $assignment->id)
                    ->lockForUpdate()
                    ->max('meeting_number') + 1));

            $duplicateMeeting = TeachingJournal::query()
                ->where('teaching_assignment_id', $assignment->id)
                ->where('meeting_number', $meetingNumber)
                ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists();

            if ($duplicateMeeting) {
                throw ValidationException::withMessages([
                    'meeting_number' => "Jurnal untuk Pertemuan ke-{$meetingNumber} pada kelas ini sudah tercatat.",
                ]);
            }

            $present = 0;
            $excused = 0;
            $sick = 0;
            $absent = 0;

            foreach ($data['attendances'] as $row) {
                match ($row['status']) {
                    'hadir' => $present++,
                    'izin' => $excused++,
                    'sakit' => $sick++,
                    'alfa' => $absent++,
                    default => null,
                };
            }

            $payload = [
                'teaching_assignment_id' => $assignment->id,
                'class_schedule_id' => ! empty($data['class_schedule_id']) ? (int) $data['class_schedule_id'] : null,
                'meeting_number' => $meetingNumber,
                'session_date' => $data['session_date'],
                'starts_time' => ! empty($data['starts_time']) ? $data['starts_time'] : null,
                'ends_time' => ! empty($data['ends_time']) ? $data['ends_time'] : null,
                'learning_mode' => $data['learning_mode'],
                'duration_hours' => (float) $data['duration_hours'],
                'topic' => trim($data['topic']),
                'activity_summary' => trim($data['activity_summary']),
                'obstacles_notes' => isset($data['obstacles_notes']) && trim($data['obstacles_notes']) !== ''
                    ? trim($data['obstacles_notes'])
                    : null,
                'present_count' => $present,
                'excused_count' => $excused,
                'sick_count' => $sick,
                'absent_count' => $absent,
                'recorded_by' => $existing?->recorded_by ?? $actor->id,
            ];

            if ($existing) {
                $existing->update($payload);
                $journal = $existing;
            } else {
                $journal = TeachingJournal::query()->create($payload);
            }

            foreach ($data['attendances'] as $row) {
                StudentAttendance::query()->updateOrCreate(
                    [
                        'teaching_journal_id' => $journal->id,
                        'student_id' => (int) $row['student_id'],
                    ],
                    [
                        'status' => $row['status'],
                        'note' => isset($row['note']) && trim((string) $row['note']) !== ''
                            ? trim((string) $row['note'])
                            : null,
                    ],
                );
            }

            return $journal->fresh(['attendances']);
        });
    }
}

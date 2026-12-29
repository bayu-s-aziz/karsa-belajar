<?php

namespace App\Actions\Academic;

use App\Models\ClassSchedule;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertClassScheduleAction
{
    /**
     * @param  array{
     *     teaching_assignment_id: int,
     *     facility_id?: ?int,
     *     day_of_week: int,
     *     starts_time: string,
     *     ends_time: string,
     *     learning_mode: string,
     *     meeting_url_or_location?: ?string,
     *     notes?: ?string,
     *     is_active?: bool
     * }  $data
     */
    public function execute(array $data, ?ClassSchedule $existing = null): ClassSchedule
    {
        $startsTime = strlen($data['starts_time']) === 5 ? $data['starts_time'].':00' : $data['starts_time'];
        $endsTime = strlen($data['ends_time']) === 5 ? $data['ends_time'].':00' : $data['ends_time'];

        if ($endsTime <= $startsTime) {
            throw ValidationException::withMessages([
                'ends_time' => 'Jam selesai harus lebih akhir daripada jam mulai.',
            ]);
        }

        $assignment = TeachingAssignment::query()
            ->with(['tutor', 'studyGroup', 'subject'])
            ->findOrFail($data['teaching_assignment_id']);

        $isActive = (bool) ($data['is_active'] ?? true);
        $facilityId = ! empty($data['facility_id']) ? (int) $data['facility_id'] : null;

        return DB::transaction(function () use ($data, $existing, $assignment, $startsTime, $endsTime, $isActive, $facilityId): ClassSchedule {
            if ($isActive && $data['learning_mode'] !== 'mandiri') {
                $baseConflictQuery = ClassSchedule::query()
                    ->with(['teachingAssignment.studyGroup', 'teachingAssignment.subject', 'teachingAssignment.tutor', 'facility'])
                    ->where('is_active', true)
                    ->where('day_of_week', $data['day_of_week'])
                    ->where('learning_mode', '!=', 'mandiri')
                    ->where('starts_time', '<', $endsTime)
                    ->where('ends_time', '>', $startsTime)
                    ->whereHas('teachingAssignment', fn ($q) => $q->where('semester_id', $assignment->semester_id))
                    ->when($existing !== null, fn ($q) => $q->where('id', '!=', $existing->id));

                // 1. Cek bentrok Tutor yang sama
                $tutorConflict = (clone $baseConflictQuery)
                    ->whereHas('teachingAssignment', fn ($q) => $q->where('tutor_id', $assignment->tutor_id))
                    ->first();

                if ($tutorConflict) {
                    $dayLabel = ClassSchedule::dayName((int) $data['day_of_week']);
                    $conflictGroup = $tutorConflict->teachingAssignment?->studyGroup?->name ?? 'kelas lain';
                    $conflictSubject = $tutorConflict->teachingAssignment?->subject?->name ?? 'mapel lain';

                    throw ValidationException::withMessages([
                        'starts_time' => "Bentrok jadwal Tutor {$assignment->tutor?->displayName()} pada hari {$dayLabel} ({$tutorConflict->starts_time}–{$tutorConflict->ends_time}) di {$conflictGroup} — {$conflictSubject}.",
                    ]);
                }

                // 2. Cek bentrok Rombel yang sama
                $groupConflict = (clone $baseConflictQuery)
                    ->whereHas('teachingAssignment', fn ($q) => $q->where('study_group_id', $assignment->study_group_id))
                    ->first();

                if ($groupConflict) {
                    $dayLabel = ClassSchedule::dayName((int) $data['day_of_week']);
                    $conflictSubject = $groupConflict->teachingAssignment?->subject?->name ?? 'mapel lain';

                    throw ValidationException::withMessages([
                        'teaching_assignment_id' => "Bentrok jadwal Rombel {$assignment->studyGroup?->name} pada hari {$dayLabel} ({$groupConflict->starts_time}–{$groupConflict->ends_time}) dengan mata pelajaran {$conflictSubject}.",
                    ]);
                }

                // 3. Cek bentrok Ruang Belajar (Facility) yang sama
                if ($facilityId !== null) {
                    $facilityConflict = (clone $baseConflictQuery)
                        ->where('facility_id', $facilityId)
                        ->first();

                    if ($facilityConflict) {
                        $dayLabel = ClassSchedule::dayName((int) $data['day_of_week']);
                        $roomName = $facilityConflict->facility?->name ?? 'ruang belajar tersebut';
                        $conflictGroup = $facilityConflict->teachingAssignment?->studyGroup?->name ?? 'rombel lain';

                        throw ValidationException::withMessages([
                            'facility_id' => "Bentrok pemakaian ruang {$roomName} pada hari {$dayLabel} ({$facilityConflict->starts_time}–{$facilityConflict->ends_time}) yang sudah dipakai {$conflictGroup}.",
                        ]);
                    }
                }
            }

            $payload = [
                'teaching_assignment_id' => $assignment->id,
                'facility_id' => $facilityId,
                'day_of_week' => (int) $data['day_of_week'],
                'starts_time' => $startsTime,
                'ends_time' => $endsTime,
                'learning_mode' => $data['learning_mode'],
                'meeting_url_or_location' => $data['meeting_url_or_location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_active' => $isActive,
            ];

            if ($existing) {
                $existing->update($payload);

                return $existing->fresh();
            }

            return ClassSchedule::query()->create($payload);
        });
    }
}

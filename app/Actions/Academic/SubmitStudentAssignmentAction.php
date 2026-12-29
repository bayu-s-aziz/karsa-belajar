<?php

namespace App\Actions\Academic;

use App\Models\AssignmentSubmission;
use App\Models\LearningAssignment;
use App\Models\Student;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitStudentAssignmentAction
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    /**
     * @param  array{answer_text?: ?string, external_link?: ?string}  $data
     */
    public function execute(
        LearningAssignment $assignment,
        Student $student,
        User $actor,
        array $data,
        ?UploadedFile $attachment = null,
    ): AssignmentSubmission {
        $assignment->loadMissing('teachingAssignment');

        if (! $assignment->is_published || $student->current_study_group_id !== $assignment->teachingAssignment?->study_group_id) {
            throw ValidationException::withMessages([
                'answer_text' => 'Tugas ini tidak tersedia untuk rombongan belajar Anda.',
            ]);
        }

        $isPastDue = now()->gt($assignment->due_at);
        if ($isPastDue && ! $assignment->allow_late_submission) {
            throw ValidationException::withMessages([
                'answer_text' => 'Batas waktu pengumpulan tugas ini telah berakhir dan tidak menerima keterlambatan.',
            ]);
        }

        $answerText = isset($data['answer_text']) ? trim($data['answer_text']) : '';
        $externalLink = isset($data['external_link']) ? trim($data['external_link']) : '';

        return DB::transaction(function () use ($assignment, $student, $actor, $answerText, $externalLink, $attachment, $isPastDue): AssignmentSubmission {
            $existing = AssignmentSubmission::query()
                ->with('attachmentDocument')
                ->where('learning_assignment_id', $assignment->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'dinilai') {
                throw ValidationException::withMessages([
                    'answer_text' => 'Tugas Anda sudah dinilai oleh Tutor dan tidak dapat diubah lagi.',
                ]);
            }

            if ($answerText === '' && $externalLink === '' && $attachment === null && ! $existing?->attachment_document_id) {
                throw ValidationException::withMessages([
                    'answer_text' => 'Isi jawaban tertulis, cantumkan tautan karya, atau unggah berkas jawaban terlebih dahulu.',
                ]);
            }

            $submission = $existing ?? AssignmentSubmission::query()->create([
                'learning_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'answer_text' => $answerText !== '' ? $answerText : null,
                'external_link' => $externalLink !== '' ? $externalLink : null,
                'submitted_at' => now(),
                'is_late' => $isPastDue,
                'status' => 'dikumpulkan',
            ]);

            if ($existing) {
                $submission->update([
                    'answer_text' => $answerText !== '' ? $answerText : $submission->answer_text,
                    'external_link' => $externalLink !== '' ? $externalLink : null,
                    'submitted_at' => now(),
                    'is_late' => $isPastDue,
                    'status' => 'dikumpulkan',
                ]);
            }

            if ($attachment instanceof UploadedFile) {
                $oldDoc = $submission->attachmentDocument;
                $newDoc = $this->privateDocuments->storeUploadedFile(
                    $attachment,
                    'jawaban_tugas',
                    $submission,
                    $actor,
                );
                $submission->update(['attachment_document_id' => $newDoc->id]);

                if ($oldDoc) {
                    $this->privateDocuments->deleteDocument($oldDoc);
                }
            }

            return $submission->fresh(['attachmentDocument']);
        });
    }
}

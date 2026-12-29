<?php

namespace App\Policies;

use App\Models\AssignmentSubmission;
use App\Models\LearningAssignment;
use App\Models\LearningModule;
use App\Models\PpdbApplication;
use App\Models\PrivateDocument;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\User;

class PrivateDocumentPolicy
{
    /**
     * @var list<string>
     */
    private const STUDENT_AND_PPDB_CATEGORIES = [
        'kk',
        'akta_lahir',
        'ktp_kia',
        'pas_foto',
        'ijazah_sebelumnya',
        'rapor_sebelumnya',
        'surat_pindah',
    ];

    public function view(User $user, PrivateDocument $document): bool
    {
        if (in_array($document->category, ['ttd_pejabat', 'stempel_lembaga'], true)) {
            return $user->can('private_documents.manage_official') || $user->can('institution.manage');
        }

        if ($document->category === 'nota_bop') {
            return $user->can('bop.view');
        }

        if ($document->category === 'bukti_bayar') {
            if ($user->can('finance.view')) {
                return true;
            }

            $payment = $document->documentable_type === StudentPayment::class && $document->documentable_id !== null
                ? StudentPayment::query()->with('student')->find($document->documentable_id)
                : StudentPayment::query()->with('student')->where('proof_document_id', $document->id)->first();

            if (! $payment || ! $payment->student) {
                return false;
            }

            if ($payment->student->user_id === $user->id) {
                return true;
            }

            return $payment->student->guardians()->where('user_id', $user->id)->exists();
        }

        if ($document->category === 'modul_ajar') {
            if ($user->can('curriculum.view') || $user->can('schedules.view')) {
                return true;
            }

            $module = $document->documentable_type === LearningModule::class && $document->documentable_id !== null
                ? LearningModule::query()->with('teachingAssignment.tutor')->find($document->documentable_id)
                : LearningModule::query()->with('teachingAssignment.tutor')->where('attachment_document_id', $document->id)->first();

            if (! $module || ! $module->teachingAssignment) {
                return false;
            }

            if ($module->teachingAssignment->tutor?->user_id === $user->id) {
                return true;
            }

            if (! $module->is_published) {
                return false;
            }

            return $this->userHasStudentInStudyGroup($user, $module->teachingAssignment->study_group_id);
        }

        if ($document->category === 'lampiran_tugas') {
            if ($user->can('curriculum.view') || $user->can('schedules.view')) {
                return true;
            }

            $assignment = $document->documentable_type === LearningAssignment::class && $document->documentable_id !== null
                ? LearningAssignment::query()->with('teachingAssignment.tutor')->find($document->documentable_id)
                : LearningAssignment::query()->with('teachingAssignment.tutor')->where('attachment_document_id', $document->id)->first();

            if (! $assignment || ! $assignment->teachingAssignment) {
                return false;
            }

            if ($assignment->teachingAssignment->tutor?->user_id === $user->id) {
                return true;
            }

            if (! $assignment->is_published) {
                return false;
            }

            return $this->userHasStudentInStudyGroup($user, $assignment->teachingAssignment->study_group_id);
        }

        if ($document->category === 'jawaban_tugas') {
            if ($user->can('curriculum.manage')) {
                return true;
            }

            $submission = $document->documentable_type === AssignmentSubmission::class && $document->documentable_id !== null
                ? AssignmentSubmission::query()
                    ->with(['student', 'learningAssignment.teachingAssignment.tutor'])
                    ->find($document->documentable_id)
                : AssignmentSubmission::query()
                    ->with(['student', 'learningAssignment.teachingAssignment.tutor'])
                    ->where('attachment_document_id', $document->id)
                    ->first();

            if (! $submission) {
                return false;
            }

            if ($submission->learningAssignment?->teachingAssignment?->tutor?->user_id === $user->id) {
                return true;
            }

            if ($submission->student?->user_id === $user->id) {
                return true;
            }

            return $submission->student !== null
                && $submission->student->guardians()->where('user_id', $user->id)->exists();
        }

        if (in_array($document->category, self::STUDENT_AND_PPDB_CATEGORIES, true)) {
            if ($document->documentable_type === PpdbApplication::class && ($user->can('ppdb.verify') || $user->can('ppdb.convert'))) {
                return true;
            }

            if ($user->can('students.manage') || $user->can('students.view_sensitive_nik')) {
                return true;
            }

            if ($document->documentable_type === Student::class && $document->documentable_id !== null) {
                $student = Student::query()->find($document->documentable_id);

                if ($student) {
                    if ($student->user_id === $user->id) {
                        return true;
                    }

                    return $student->guardians()->where('user_id', $user->id)->exists();
                }
            }

            if ($document->documentable_type === PpdbApplication::class && $document->documentable_id !== null) {
                $application = PpdbApplication::query()->find($document->documentable_id);
                if ($application?->converted_student_id) {
                    $student = Student::query()->find($application->converted_student_id);
                    if ($student && ($student->user_id === $user->id || $student->guardians()->where('user_id', $user->id)->exists())) {
                        return true;
                    }
                }
            }

            return false;
        }

        if ($document->uploaded_by !== null && $document->uploaded_by === $user->id) {
            return true;
        }

        return $user->can('private_documents.manage_official');
    }

    public function delete(User $user, PrivateDocument $document): bool
    {
        return $user->can('private_documents.manage_official') || $user->can('students.manage');
    }

    private function userHasStudentInStudyGroup(User $user, int $studyGroupId): bool
    {
        if ($user->student && $user->student->current_study_group_id === $studyGroupId) {
            return true;
        }

        return $user->guardianLinks()
            ->whereHas('student', fn ($q) => $q->where('current_study_group_id', $studyGroupId))
            ->exists();
    }
}

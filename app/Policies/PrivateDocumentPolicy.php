<?php

namespace App\Policies;

use App\Models\PpdbApplication;
use App\Models\PrivateDocument;
use App\Models\Student;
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
}

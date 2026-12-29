<?php

namespace App\Policies;

use App\Models\PrivateDocument;
use App\Models\User;

class PrivateDocumentPolicy
{
    public function view(User $user, PrivateDocument $document): bool
    {
        if (in_array($document->category, ['ttd_pejabat', 'stempel_lembaga'], true)) {
            return $user->can('private_documents.manage_official') || $user->can('institution.manage');
        }

        if ($document->uploaded_by !== null && $document->uploaded_by === $user->id) {
            return true;
        }

        return $user->can('private_documents.manage_official');
    }

    public function delete(User $user, PrivateDocument $document): bool
    {
        return $user->can('private_documents.manage_official');
    }
}

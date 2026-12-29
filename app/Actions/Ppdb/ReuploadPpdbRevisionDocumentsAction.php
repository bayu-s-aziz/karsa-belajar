<?php

namespace App\Actions\Ppdb;

use App\Models\PpdbApplication;
use App\Services\PrivateDocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReuploadPpdbRevisionDocumentsAction
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    /**
     * @param  array<string, UploadedFile|null>  $files
     */
    public function execute(PpdbApplication $application, array $files): PpdbApplication
    {
        if ($application->status !== 'perlu_revisi') {
            throw ValidationException::withMessages([
                'status' => 'Unggah ulang berkas hanya dapat dilakukan saat status pendaftaran Perlu Revisi.',
            ]);
        }

        $uploadedAny = false;
        foreach (SubmitPpdbApplicationAction::UPLOAD_FIELD_TO_CATEGORY as $field => $category) {
            if (($files[$field] ?? null) instanceof UploadedFile) {
                $uploadedAny = true;
                break;
            }
        }

        if (! $uploadedAny) {
            throw ValidationException::withMessages([
                'doc_kk' => 'Pilih minimal satu berkas revisi yang akan diunggah ulang.',
            ]);
        }

        return DB::transaction(function () use ($application, $files): PpdbApplication {
            foreach (SubmitPpdbApplicationAction::UPLOAD_FIELD_TO_CATEGORY as $field => $category) {
                $file = $files[$field] ?? null;
                if (! ($file instanceof UploadedFile)) {
                    continue;
                }

                $existing = $application->documents()->where('category', $category)->get();
                foreach ($existing as $oldDoc) {
                    $this->privateDocuments->deleteDocument($oldDoc);
                }

                $newDoc = $this->privateDocuments->storeUploadedFile($file, $category, $application);
                $newDoc->update([
                    'verification_status' => 'menunggu',
                    'verification_notes' => 'Diunggah ulang oleh pendaftar pada '.now()->translatedFormat('d M Y H:i'),
                ]);
            }

            $application->update([
                'status' => 'menunggu_verifikasi',
                'revision_notes' => null,
            ]);

            return $application->fresh();
        });
    }
}

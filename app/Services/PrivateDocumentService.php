<?php

namespace App\Services;

use App\Models\PrivateDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class PrivateDocumentService
{
    public function storeUploadedFile(
        UploadedFile $file,
        string $category,
        ?Model $owner = null,
        ?User $uploader = null,
    ): PrivateDocument {
        $uuid = (string) Str::uuid();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $directory = sprintf('%s/%s', trim($category, '/'), now()->format('Y'));
        $filename = "{$uuid}.{$extension}";
        $storagePath = "{$directory}/{$filename}";

        Storage::disk('local')->putFileAs($directory, $file, $filename);

        $fullPath = Storage::disk('local')->path($storagePath);
        $sha256 = hash_file('sha256', $fullPath) ?: hash('sha256', $storagePath);

        return PrivateDocument::query()->create([
            'uuid' => $uuid,
            'documentable_type' => $owner?->getMorphClass(),
            'documentable_id' => $owner?->getKey(),
            'category' => $category,
            'disk' => 'local',
            'storage_path' => $storagePath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => (int) $file->getSize(),
            'sha256_hash' => $sha256,
            'uploaded_by' => $uploader?->id,
            'verification_status' => 'valid',
        ]);
    }

    public function storeRawContent(
        string $binaryContent,
        string $originalName,
        string $mimeType,
        string $category,
        ?Model $owner = null,
        ?User $uploader = null,
    ): PrivateDocument {
        $uuid = (string) Str::uuid();
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION) ?: 'bin');
        $directory = sprintf('%s/%s', trim($category, '/'), now()->format('Y'));
        $storagePath = "{$directory}/{$uuid}.{$extension}";

        Storage::disk('local')->put($storagePath, $binaryContent);

        return PrivateDocument::query()->create([
            'uuid' => $uuid,
            'documentable_type' => $owner?->getMorphClass(),
            'documentable_id' => $owner?->getKey(),
            'category' => $category,
            'disk' => 'local',
            'storage_path' => $storagePath,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($binaryContent),
            'sha256_hash' => hash('sha256', $binaryContent),
            'uploaded_by' => $uploader?->id,
            'verification_status' => 'valid',
        ]);
    }

    public function deleteDocument(?PrivateDocument $document): void
    {
        if (! $document) {
            return;
        }

        if (Storage::disk($document->disk)->exists($document->storage_path)) {
            Storage::disk($document->disk)->delete($document->storage_path);
        }

        $document->delete();
    }

    public function temporarySignedUrl(?PrivateDocument $document, int $minutes = 15): ?string
    {
        if (! $document) {
            return null;
        }

        return URL::temporarySignedRoute(
            'private-documents.show',
            now()->addMinutes($minutes),
            ['privateDocument' => $document->uuid],
        );
    }

    public function readAsDataUri(?PrivateDocument $document): ?string
    {
        if (! $document || ! Storage::disk($document->disk)->exists($document->storage_path)) {
            return null;
        }

        $binary = Storage::disk($document->disk)->get($document->storage_path);

        return sprintf('data:%s;base64,%s', $document->mime_type, base64_encode($binary));
    }
}

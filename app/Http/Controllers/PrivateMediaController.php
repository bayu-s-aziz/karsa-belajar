<?php

namespace App\Http\Controllers;

use App\Models\PrivateDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateMediaController extends Controller
{
    public function show(PrivateDocument $privateDocument): BinaryFileResponse
    {
        Gate::authorize('view', $privateDocument);

        if (! Storage::disk($privateDocument->disk)->exists($privateDocument->storage_path)) {
            abort(404, 'Berkas dokumen tidak ditemukan.');
        }

        $fullPath = Storage::disk($privateDocument->disk)->path($privateDocument->storage_path);

        $response = response()->file($fullPath, [
            'Content-Type' => $privateDocument->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($privateDocument->original_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store', true);
        $response->headers->addCacheControlDirective('must-revalidate', true);
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}

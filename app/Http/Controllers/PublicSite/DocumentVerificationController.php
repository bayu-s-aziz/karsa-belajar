<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\DocumentVerification;
use Inertia\Inertia;
use Inertia\Response;

class DocumentVerificationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/Verification/Show', [
            'searchedCode' => null,
            'verification' => null,
        ]);
    }

    public function show(string $code): Response
    {
        $normalized = strtoupper(trim($code));

        $record = DocumentVerification::query()
            ->where('verification_code', $normalized)
            ->first();

        if ($record) {
            $record->increment('scan_count');
            $record->forceFill(['last_scanned_at' => now()])->save();
        }

        return Inertia::render('public/Verification/Show', [
            'searchedCode' => $normalized,
            'verification' => $record ? [
                'verification_code' => $record->verification_code,
                'document_type' => $record->document_type,
                'document_number' => $record->document_number,
                'holder_name' => $record->holder_name,
                'holder_identifier_masked' => $record->holder_identifier_masked,
                'summary' => $record->summary_json ?? [],
                'issued_at' => $record->issued_at->toIso8601String(),
                'signer_name' => $record->signer_name,
                'signer_role' => $record->signer_role,
                'status' => $record->status,
                'revoked_reason' => $record->revoked_reason,
                'scan_count' => $record->scan_count,
            ] : null,
        ]);
    }
}

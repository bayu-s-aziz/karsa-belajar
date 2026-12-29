<?php

namespace App\Services;

use App\Models\DocumentVerification;
use App\Models\InstitutionProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class LetterheadSpecimenPdfService
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function renderSpecimen(InstitutionProfile $profile): Response
    {
        $profile->loadMissing(['headmasterSignature', 'institutionStamp']);

        $verification = DocumentVerification::query()
            ->where('status', 'valid')
            ->latest('issued_at')
            ->first();

        $verificationCode = $verification?->verification_code ?? 'KRS-2026-CONTOH01';
        $verifyUrl = route('public.verification.show', ['code' => $verificationCode]);

        $logoDataUri = null;
        if ($profile->logo_public_path) {
            $logoPath = storage_path('app/public/'.$profile->logo_public_path);
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.letterhead-specimen', [
            'profile' => $profile,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $this->privateDocuments->readAsDataUri($profile->headmasterSignature),
            'stampDataUri' => $this->privateDocuments->readAsDataUri($profile->institutionStamp),
            'qrDataUri' => $this->qrCodes->makeSvgDataUri($verifyUrl),
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'printedAt' => now()->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('contoh-kop-resmi-karsa-belajar.pdf');
    }
}

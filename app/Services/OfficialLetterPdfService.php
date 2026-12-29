<?php

namespace App\Services;

use App\Actions\Letters\IssueOfficialLetterAction;
use App\Models\InstitutionProfile;
use App\Models\OfficialLetter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class OfficialLetterPdfService
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function render(OfficialLetter $letter): Response
    {
        $letter->loadMissing([
            'academicYear',
            'recipientStudent.educationProgram',
            'recipientStudent.currentProgramLevel',
            'recipientStudent.currentStudyGroup',
            'recipientTutor',
            'verification',
        ]);

        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();

        $verificationCode = $letter->verification?->verification_code
            ?? ('KRS-SRT-'.$letter->id);
        $verifyUrl = route('public.verification.show', ['code' => $verificationCode]);

        $logoDataUri = null;
        if ($profile?->logo_public_path) {
            $logoPath = storage_path('app/public/'.$profile->logo_public_path);
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.official-letter', [
            'profile' => $profile,
            'letter' => $letter,
            'typeHeading' => strtoupper(IssueOfficialLetterAction::typeLabel($letter->letter_type)),
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'qrDataUri' => $this->qrCodes->makeSvgDataUri($verifyUrl),
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'issuedDateLabel' => $letter->issued_date->translatedFormat('d F Y'),
            'eventDateLabel' => $letter->event_or_effective_date?->translatedFormat('l, d F Y'),
        ])->setPaper('a4', 'portrait');

        $safeFile = str_replace(['/', ' '], '-', $letter->letter_number);

        return $pdf->stream("surat-resmi-{$safeFile}.pdf");
    }
}

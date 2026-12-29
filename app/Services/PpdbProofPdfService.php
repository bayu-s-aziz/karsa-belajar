<?php

namespace App\Services;

use App\Models\InstitutionProfile;
use App\Models\PpdbApplication;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PpdbProofPdfService
{
    public function __construct(
        private readonly QrCodeService $qrCodes,
    ) {}

    public function render(PpdbApplication $application): Response
    {
        $application->loadMissing([
            'wave.academicYear',
            'educationProgram',
            'targetProgramLevel',
            'assignedProgramLevel',
            'assignedStudyGroup',
            'documents',
            'convertedStudent.documents',
            'verificationRecord',
        ]);

        $profile = InstitutionProfile::query()->first();

        $verificationCode = $application->verificationRecord?->verification_code
            ?? ('KRS-'.str_replace('-', '', $application->registration_number));
        $verifyUrl = route('public.verification.show', ['code' => $verificationCode]);

        $logoDataUri = null;
        if ($profile?->logo_public_path) {
            $logoPath = storage_path('app/public/'.$profile->logo_public_path);
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
            }
        }

        $documents = $application->documents->isNotEmpty()
            ? $application->documents
            : ($application->convertedStudent?->documents ?? collect());

        $pdf = Pdf::loadView('pdf.ppdb-proof', [
            'profile' => $profile,
            'application' => $application,
            'maskedNik' => Student::maskIdentifier($application->nik),
            'documents' => $documents,
            'logoDataUri' => $logoDataUri,
            'qrDataUri' => $this->qrCodes->makeSvgDataUri($verifyUrl),
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'printedAt' => now()->translatedFormat('d F Y, H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("bukti-ppdb-{$application->registration_number}.pdf");
    }
}

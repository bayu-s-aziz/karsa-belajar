<?php

namespace App\Services;

use App\Models\InstitutionProfile;
use App\Models\StudentPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PaymentReceiptPdfService
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function render(StudentPayment $payment): Response
    {
        $payment->loadMissing([
            'student.educationProgram',
            'student.currentStudyGroup',
            'invoice',
            'cashAccount',
            'receiver',
            'verification',
        ]);

        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();

        $receiptNumber = $payment->receipt_number ?: sprintf('KWT-DRAFT-%04d', $payment->id);
        $verificationCode = $payment->verification?->verification_code
            ?? ('KRS-'.str_replace('-', '', $receiptNumber));
        $verifyUrl = route('public.verification.show', ['code' => $verificationCode]);

        $logoDataUri = null;
        if ($profile?->logo_public_path) {
            $logoPath = storage_path('app/public/'.$profile->logo_public_path);
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'profile' => $profile,
            'payment' => $payment,
            'receiptNumber' => $receiptNumber,
            'logoDataUri' => $logoDataUri,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'qrDataUri' => $this->qrCodes->makeSvgDataUri($verifyUrl),
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'paymentDateLabel' => $payment->payment_date->translatedFormat('d F Y'),
            'remainingAfterPayment' => $payment->invoice ? $payment->invoice->remainingAmount() : 0.0,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("kuitansi-{$receiptNumber}.pdf");
    }
}

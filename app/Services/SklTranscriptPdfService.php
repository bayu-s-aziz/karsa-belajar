<?php

namespace App\Services;

use App\Models\GraduationRecord;
use App\Models\InstitutionProfile;
use App\Models\SubjectAssessment;
use App\Models\UpkExamRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class SklTranscriptPdfService
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function render(GraduationRecord $record): Response
    {
        $record->loadMissing([
            'student.educationProgram',
            'academicYear',
            'educationProgram',
            'finalStudyGroup',
            'verification',
        ]);

        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();

        $assessments = SubjectAssessment::query()
            ->where('student_id', $record->student_id)
            ->with(['teachingAssignment.subject'])
            ->get()
            ->groupBy(static fn (SubjectAssessment $a): int => (int) ($a->teachingAssignment?->subject_id ?? 0));

        $upkBySubject = UpkExamRecord::query()
            ->where('student_id', $record->student_id)
            ->where('academic_year_id', $record->academic_year_id)
            ->with('subject')
            ->get()
            ->keyBy('subject_id');

        $subjectIds = $assessments->keys()->merge($upkBySubject->keys())->filter(static fn (int $id): bool => $id > 0)->unique()->values();

        $transcriptRows = $subjectIds->map(static function (int $subjectId) use ($assessments, $upkBySubject): array {
            $assessRows = $assessments->get($subjectId, collect());
            /** @var UpkExamRecord|null $upk */
            $upk = $upkBySubject->get($subjectId);
            $subject = $upk?->subject ?? $assessRows->first()?->teachingAssignment?->subject;

            $reportScore = $assessRows->isNotEmpty() ? round((float) $assessRows->avg('final_score'), 2) : null;
            $upkScore = $upk ? round((float) $upk->final_upk_score, 2) : null;

            $combinedScore = match (true) {
                $reportScore !== null && $upkScore !== null => round(($reportScore * 0.60) + ($upkScore * 0.40), 2),
                $upkScore !== null => $upkScore,
                default => $reportScore ?? 0.0,
            };

            $skkWeight = $assessRows->isNotEmpty()
                ? (int) $assessRows->sum('skk_earned')
                : ($subject?->default_skk_weight ?? 0);

            return [
                'code' => $subject?->code ?? '-',
                'name' => $subject?->name ?? '-',
                'category' => $subject?->group_category ?? 'umum',
                'report_score' => $reportScore,
                'upk_score' => $upkScore,
                'final_score' => $combinedScore,
                'skk_weight' => $skkWeight,
            ];
        })->sortBy('code')->values()->all();

        $verificationCode = $record->verification?->verification_code
            ?? ('KRS-SKL-'.$record->id);
        $verifyUrl = route('public.verification.show', ['code' => $verificationCode]);

        $logoDataUri = null;
        if ($profile?->logo_public_path) {
            $logoPath = storage_path('app/public/'.$profile->logo_public_path);
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.skl-transcript', [
            'profile' => $profile,
            'record' => $record,
            'transcriptRows' => $transcriptRows,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'qrDataUri' => $this->qrCodes->makeSvgDataUri($verifyUrl),
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'graduationDateLabel' => $record->graduation_date->translatedFormat('d F Y'),
            'plenaryDateLabel' => ($record->plenary_meeting_date ?? $record->graduation_date)->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        $safeFile = str_replace(['/', ' '], '-', $record->skl_number);

        return $pdf->stream("skl-transkrip-{$safeFile}.pdf");
    }
}

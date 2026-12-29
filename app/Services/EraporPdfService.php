<?php

namespace App\Services;

use App\Models\InstitutionProfile;
use App\Models\SemesterReport;
use App\Models\SubjectAssessment;
use App\Models\TeachingAssignment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class EraporPdfService
{
    public function __construct(
        private readonly PrivateDocumentService $privateDocuments,
        private readonly QrCodeService $qrCodes,
    ) {}

    public function render(SemesterReport $report): Response
    {
        $report->loadMissing([
            'student.educationProgram',
            'academicYear',
            'semester',
            'studyGroup.homeroomTutor',
            'programLevel',
            'verification',
        ]);

        $profile = InstitutionProfile::query()->with(['headmasterSignature', 'institutionStamp'])->first();

        $assignmentIds = TeachingAssignment::query()
            ->where('semester_id', $report->semester_id)
            ->where('study_group_id', $report->study_group_id)
            ->pluck('id')
            ->all();

        $assessments = SubjectAssessment::query()
            ->where('student_id', $report->student_id)
            ->whereIn('teaching_assignment_id', $assignmentIds)
            ->with(['teachingAssignment.subject'])
            ->get()
            ->sortBy(static fn (SubjectAssessment $a): string => sprintf(
                '%03d-%s',
                $a->teachingAssignment?->subject?->sort_order ?? 999,
                $a->teachingAssignment?->subject?->name ?? '',
            ))
            ->values();

        $groupedAssessments = [
            'Kelompok Mata Pelajaran Umum' => $assessments->filter(static fn (SubjectAssessment $a): bool => ($a->teachingAssignment?->subject?->group_category ?? 'umum') === 'umum')->values(),
            'Kelompok Pemberdayaan' => $assessments->filter(static fn (SubjectAssessment $a): bool => ($a->teachingAssignment?->subject?->group_category ?? '') === 'pemberdayaan')->values(),
            'Kelompok Keterampilan & Keaksaraan' => $assessments->filter(static fn (SubjectAssessment $a): bool => in_array($a->teachingAssignment?->subject?->group_category ?? '', ['keterampilan', 'keaksaraan'], true))->values(),
        ];

        $verificationCode = $report->verification?->verification_code
            ?? ('KRS-'.str_replace('-', '', $report->report_number));
        $verifyUrl = route('public.verification.show', ['code' => $verificationCode]);

        $logoDataUri = null;
        if ($profile?->logo_public_path) {
            $logoPath = storage_path('app/public/'.$profile->logo_public_path);
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($logoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.erapor', [
            'profile' => $profile,
            'report' => $report,
            'groupedAssessments' => $groupedAssessments,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->headmasterSignature) : null,
            'stampDataUri' => $profile ? $this->privateDocuments->readAsDataUri($profile->institutionStamp) : null,
            'qrDataUri' => $this->qrCodes->makeSvgDataUri($verifyUrl),
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'issuedLabel' => ($report->issued_date ?? now())->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("erapor-{$report->report_number}.pdf");
    }
}

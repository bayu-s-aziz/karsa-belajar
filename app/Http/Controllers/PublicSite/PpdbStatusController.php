<?php

namespace App\Http\Controllers\PublicSite;

use App\Actions\Ppdb\ReuploadPpdbRevisionDocumentsAction;
use App\Actions\Ppdb\SubmitPpdbApplicationAction;
use App\Http\Controllers\Controller;
use App\Models\PpdbApplication;
use App\Models\Student;
use App\Services\PpdbProofPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class PpdbStatusController extends Controller
{
    public function index(Request $request): Response
    {
        $requestedNumber = strtoupper(trim((string) $request->string('nomor', '')));
        $verifiedNumbers = $request->session()->get('verified_ppdb_registrations', []);

        $result = null;
        if ($requestedNumber !== '' && in_array($requestedNumber, $verifiedNumbers, true)) {
            $application = PpdbApplication::query()
                ->where('registration_number', $requestedNumber)
                ->with([
                    'wave:id,name',
                    'educationProgram:id,name,equivalency_label',
                    'targetProgramLevel:id,name',
                    'assignedProgramLevel:id,name',
                    'assignedStudyGroup:id,name,code',
                    'convertedStudent:id,nis_local,full_name,status',
                    'documents',
                ])
                ->first();

            if ($application) {
                $proofSignedUrl = URL::temporarySignedRoute(
                    'public.ppdb.proof-pdf',
                    now()->addMinutes(30),
                    ['registrationNumber' => $application->registration_number],
                );

                $result = [
                    'registration_number' => $application->registration_number,
                    'full_name' => $application->full_name,
                    'masked_nik' => Student::maskIdentifier($application->nik),
                    'birth_date' => $application->birth_date->toDateString(),
                    'wave_name' => $application->wave?->name ?? '-',
                    'program_name' => $application->educationProgram?->name ?? '-',
                    'equivalency_label' => $application->educationProgram?->equivalency_label ?? '-',
                    'applicant_type' => $application->applicant_type,
                    'preferred_learning_mode' => $application->preferred_learning_mode,
                    'status' => $application->status,
                    'revision_notes' => $application->revision_notes,
                    'rejection_reason' => $application->rejection_reason,
                    'assigned_level_name' => $application->assignedProgramLevel?->name ?? $application->targetProgramLevel?->name,
                    'assigned_study_group_name' => $application->assignedStudyGroup?->name,
                    'converted_nis_local' => $application->convertedStudent?->nis_local,
                    'created_at' => $application->created_at?->toIso8601String(),
                    'verified_at' => $application->verified_at?->toIso8601String(),
                    'proof_pdf_url' => $proofSignedUrl,
                    'documents' => $application->documents->map(static fn ($doc): array => [
                        'id' => $doc->id,
                        'category' => $doc->category,
                        'original_name' => $doc->original_name,
                        'verification_status' => $doc->verification_status,
                        'verification_notes' => $doc->verification_notes,
                    ])->all(),
                ];
            }
        }

        return Inertia::render('public/Ppdb/Status', [
            'initialNumber' => $requestedNumber,
            'result' => $result,
        ]);
    }

    public function check(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:30'],
            'birth_date' => ['required', 'date'],
        ], [], [
            'registration_number' => 'nomor registrasi',
            'birth_date' => 'tanggal lahir',
        ]);

        $normalized = strtoupper(trim($validated['registration_number']));

        $application = PpdbApplication::query()
            ->where('registration_number', $normalized)
            ->whereDate('birth_date', $validated['birth_date'])
            ->first();

        if (! $application) {
            return back()
                ->withInput($request->only('registration_number'))
                ->withErrors([
                    'registration_number' => 'Kombinasi Nomor Registrasi dan Tanggal Lahir tidak ditemukan. Periksa kembali bukti pendaftaran Anda.',
                ]);
        }

        $verified = $request->session()->get('verified_ppdb_registrations', []);
        $verified[] = $application->registration_number;
        $request->session()->put('verified_ppdb_registrations', array_values(array_unique($verified)));

        return redirect()->route('public.ppdb.status.index', ['nomor' => $application->registration_number]);
    }

    public function reupload(
        Request $request,
        string $registrationNumber,
        ReuploadPpdbRevisionDocumentsAction $action,
    ): RedirectResponse {
        $normalized = strtoupper(trim($registrationNumber));
        $verifiedNumbers = $request->session()->get('verified_ppdb_registrations', []);

        if (! in_array($normalized, $verifiedNumbers, true)) {
            abort(403, 'Silakan verifikasi Nomor Registrasi dan Tanggal Lahir Anda terlebih dahulu.');
        }

        $application = PpdbApplication::query()
            ->where('registration_number', $normalized)
            ->firstOrFail();

        $request->validate([
            'doc_kk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_akta_lahir' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_ktp_kia' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_pas_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'doc_ijazah_rapor' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'doc_surat_pindah' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $files = [];
        foreach (array_keys(SubmitPpdbApplicationAction::UPLOAD_FIELD_TO_CATEGORY) as $field) {
            $files[$field] = $request->file($field);
        }

        $action->execute($application, $files);

        return redirect()
            ->route('public.ppdb.status.index', ['nomor' => $application->registration_number])
            ->with('success', 'Berkas revisi berhasil diunggah ulang. Pendaftaran Anda kini kembali masuk antrean verifikasi.');
    }

    public function proofPdf(string $registrationNumber, PpdbProofPdfService $pdfService): HttpResponse
    {
        $application = PpdbApplication::query()
            ->where('registration_number', strtoupper(trim($registrationNumber)))
            ->firstOrFail();

        return $pdfService->render($application);
    }
}

<?php

namespace App\Http\Controllers\Belajar;

use App\Actions\Alumni\SaveAlumniTracerAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Belajar\SavePortalAlumniTracerRequest;
use App\Http\Requests\Belajar\StoreLetterRequestFormRequest;
use App\Models\LetterRequest;
use App\Models\OfficialLetter;
use App\Models\Student;
use App\Services\OfficialLetterPdfService;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LetterAndAlumniController extends Controller
{
    public function index(Request $request): Response
    {
        $linkedStudents = $this->resolveLinkedStudents($request);
        $requestedWbId = $request->integer('wb');
        $selectedStudent = $requestedWbId > 0
            ? ($linkedStudents->firstWhere('id', $requestedWbId) ?? $linkedStudents->first())
            : $linkedStudents->first();

        $letterRequests = [];
        $officialLetters = [];
        $alumniTracer = null;

        if ($selectedStudent) {
            $letterRequests = LetterRequest::query()
                ->where('student_id', $selectedStudent->id)
                ->with(['officialLetter.verification:id,verification_code'])
                ->orderByDesc('created_at')
                ->get()
                ->map(static function (LetterRequest $req): array {
                    $letter = $req->officialLetter;
                    $isPublished = $letter !== null && $letter->status === 'terbit';

                    return [
                        'id' => $req->id,
                        'request_code' => $req->request_code,
                        'letter_type' => $req->letter_type,
                        'purpose' => $req->purpose,
                        'destination_institution' => $req->destination_institution,
                        'notes' => $req->notes,
                        'status' => $req->status,
                        'review_notes' => $req->review_notes,
                        'created_at' => $req->created_at?->toIso8601String(),
                        'reviewed_at' => $req->reviewed_at?->toIso8601String(),
                        'official_letter_number' => $isPublished ? $letter->letter_number : null,
                        'pdf_url' => $isPublished ? route('belajar.letters.pdf', $letter) : null,
                        'verification_code' => $isPublished ? $letter->verification?->verification_code : null,
                        'verification_url' => ($isPublished && $letter->verification)
                            ? route('public.verification.show', ['code' => $letter->verification->verification_code])
                            : null,
                    ];
                })->all();

            $officialLetters = OfficialLetter::query()
                ->where('recipient_student_id', $selectedStudent->id)
                ->where('status', 'terbit')
                ->with('verification:id,verification_code')
                ->orderByDesc('issued_date')
                ->orderByDesc('id')
                ->get()
                ->map(static fn (OfficialLetter $letter): array => [
                    'id' => $letter->id,
                    'letter_number' => $letter->letter_number,
                    'letter_type' => $letter->letter_type,
                    'subject' => $letter->subject,
                    'purpose' => $letter->purpose,
                    'issued_date' => $letter->issued_date->toDateString(),
                    'verification_code' => $letter->verification?->verification_code,
                    'verification_url' => $letter->verification
                        ? route('public.verification.show', ['code' => $letter->verification->verification_code])
                        : null,
                    'pdf_url' => route('belajar.letters.pdf', $letter),
                ])->all();

            if ($selectedStudent->status === 'lulus') {
                $selectedStudent->loadMissing('alumniTracer');
                $tr = $selectedStudent->alumniTracer;
                if ($tr) {
                    $alumniTracer = [
                        'graduation_year' => $tr->graduation_year,
                        'activity_status' => $tr->activity_status,
                        'destination_institution' => $tr->destination_institution,
                        'position_or_major' => $tr->position_or_major,
                        'city' => $tr->city,
                        'skill_relevance' => $tr->skill_relevance,
                        'income_bracket' => $tr->income_bracket,
                        'contact_phone' => $tr->contact_phone,
                        'testimonial_quote' => $tr->testimonial_quote,
                        'is_featured_testimonial' => (bool) $tr->is_featured_testimonial,
                        'recorded_at' => $tr->recorded_at?->toDateString(),
                    ];
                }
            }
        }

        return Inertia::render('belajar/LettersAndAlumni', [
            'linkedStudents' => $linkedStudents->map(static fn (Student $s): array => [
                'id' => $s->id,
                'nis_local' => $s->nis_local,
                'full_name' => $s->full_name,
                'status' => $s->status,
                'program_name' => $s->educationProgram?->name ?? '-',
                'study_group_name' => $s->currentStudyGroup?->name,
            ])->all(),
            'selectedStudent' => $selectedStudent ? [
                'id' => $selectedStudent->id,
                'nis_local' => $selectedStudent->nis_local,
                'full_name' => $selectedStudent->full_name,
                'status' => $selectedStudent->status,
                'program_name' => $selectedStudent->educationProgram?->name ?? '-',
                'graduation_date' => $selectedStudent->graduation_date?->toDateString(),
            ] : null,
            'letterRequests' => $letterRequests,
            'officialLetters' => $officialLetters,
            'alumniTracer' => $alumniTracer,
        ]);
    }

    public function storeRequest(
        StoreLetterRequestFormRequest $request,
        SequenceGeneratorService $sequence,
    ): RedirectResponse {
        $validated = $request->validated();
        $linkedStudents = $this->resolveLinkedStudents($request);
        /** @var Student|null $student */
        $student = $linkedStudents->firstWhere('id', (int) $validated['student_id']);

        if (! $student) {
            abort(403, 'Anda tidak berhak mengajukan surat atas nama Warga Belajar lain.');
        }

        if ($validated['letter_type'] === 'keterangan_lulus' && $student->status !== 'lulus') {
            throw ValidationException::withMessages([
                'letter_type' => 'Surat Keterangan Kelulusan hanya dapat diajukan bagi Warga Belajar yang telah berstatus Lulus.',
            ]);
        }

        $code = $sequence->nextCode('LP', now()->format('Y'), 4);

        LetterRequest::query()->create([
            'request_code' => $code,
            'student_id' => $student->id,
            'requested_by' => $request->user()->id,
            'letter_type' => $validated['letter_type'],
            'purpose' => trim($validated['purpose']),
            'destination_institution' => isset($validated['destination_institution']) && trim((string) $validated['destination_institution']) !== ''
                ? trim((string) $validated['destination_institution'])
                : null,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
            'status' => 'diajukan',
        ]);

        return back()->with('success', "Pengajuan surat {$code} berhasil dikirim ke Tata Usaha PKBM untuk diverifikasi.");
    }

    public function saveTracer(
        SavePortalAlumniTracerRequest $request,
        SaveAlumniTracerAction $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $linkedStudents = $this->resolveLinkedStudents($request);
        /** @var Student|null $student */
        $student = $linkedStudents->firstWhere('id', (int) $validated['student_id']);

        if (! $student) {
            abort(403, 'Anda tidak berhak mengisi Tracer Study atas nama Alumni lain.');
        }

        $action->execute($student, $validated, $request->user(), allowWebsiteCuration: false);

        return back()->with('success', 'Data Tracer Study Alumni berhasil disimpan. Terima kasih telah memperbarui jejak lulusan PKBM.');
    }

    public function pdf(OfficialLetter $letter, OfficialLetterPdfService $pdfService): HttpResponse
    {
        Gate::authorize('downloadPdf', $letter);

        return $pdfService->render($letter);
    }

    /**
     * @return Collection<int, Student>
     */
    private function resolveLinkedStudents(Request $request): Collection
    {
        $user = $request->user();
        if ($user->student) {
            return collect([$user->student->load(['educationProgram:id,name', 'currentStudyGroup:id,name'])]);
        }

        return $user->guardianLinks()
            ->with(['student.educationProgram:id,name', 'student.currentStudyGroup:id,name'])
            ->get()
            ->pluck('student')
            ->filter()
            ->values();
    }
}

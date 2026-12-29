<?php

namespace App\Actions\Letters;

use App\Models\AcademicYear;
use App\Models\LetterRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewLetterRequestAction
{
    public function __construct(
        private readonly IssueOfficialLetterAction $issueLetter,
    ) {}

    public function execute(
        LetterRequest $letterRequest,
        string $decision,
        ?string $reviewNotes,
        User $reviewer,
    ): LetterRequest {
        if (! in_array($decision, ['disetujui', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan verifikasi surat tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($letterRequest, $decision, $reviewNotes, $reviewer): LetterRequest {
            $locked = LetterRequest::query()
                ->with('student')
                ->lockForUpdate()
                ->findOrFail($letterRequest->id);

            if ($locked->status !== 'diajukan') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan surat ini sudah diproses sebelumnya.',
                ]);
            }

            $officialLetterId = null;

            if ($decision === 'disetujui') {
                $activeYear = AcademicYear::query()->where('is_active', true)->first();

                $letter = $this->issueLetter->execute([
                    'letter_type' => $locked->letter_type,
                    'academic_year_id' => $activeYear?->id,
                    'recipient_student_id' => $locked->student_id,
                    'subject' => IssueOfficialLetterAction::typeLabel($locked->letter_type).' — '.($locked->student?->full_name ?? ''),
                    'purpose' => $locked->purpose,
                    'destination_institution' => $locked->destination_institution,
                    'body_notes' => $locked->notes,
                    'issued_date' => now()->toDateString(),
                ], $reviewer);

                $officialLetterId = $letter->id;
            }

            $locked->update([
                'status' => $decision,
                'official_letter_id' => $officialLetterId,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== null && trim($reviewNotes) !== '' ? trim($reviewNotes) : null,
            ]);

            return $locked->fresh(['officialLetter.verification', 'student']);
        });
    }
}

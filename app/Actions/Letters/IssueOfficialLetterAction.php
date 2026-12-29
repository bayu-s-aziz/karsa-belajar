<?php

namespace App\Actions\Letters;

use App\Models\DocumentVerification;
use App\Models\InstitutionProfile;
use App\Models\OfficialLetter;
use App\Models\Student;
use App\Models\Tutor;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;

class IssueOfficialLetterAction
{
    private const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    public function __construct(
        private readonly SequenceGeneratorService $sequence,
    ) {}

    /**
     * @param  array{
     *     letter_type: string,
     *     academic_year_id?: ?int,
     *     recipient_student_id?: ?int,
     *     recipient_tutor_id?: ?int,
     *     recipient_name?: ?string,
     *     recipient_subtitle?: ?string,
     *     subject: string,
     *     purpose?: ?string,
     *     body_notes?: ?string,
     *     destination_institution?: ?string,
     *     event_or_effective_date?: ?string,
     *     event_time_or_duration?: ?string,
     *     event_location?: ?string,
     *     issued_date?: ?string
     * }  $data
     */
    public function execute(array $data, User $actor): OfficialLetter
    {
        $profile = InstitutionProfile::query()->first();

        return DB::transaction(function () use ($data, $actor, $profile): OfficialLetter {
            $issuedDate = $data['issued_date'] ?? now()->toDateString();
            $timestamp = strtotime($issuedDate) ?: time();
            $year = date('Y', $timestamp);
            $month = (int) date('n', $timestamp);
            $roman = self::ROMAN_MONTHS[$month] ?? 'I';

            $student = ! empty($data['recipient_student_id'])
                ? Student::query()->with(['educationProgram', 'currentStudyGroup'])->find((int) $data['recipient_student_id'])
                : null;
            $tutor = ! empty($data['recipient_tutor_id'])
                ? Tutor::query()->find((int) $data['recipient_tutor_id'])
                : null;

            $recipientName = trim((string) ($data['recipient_name'] ?? ''));
            $recipientSubtitle = isset($data['recipient_subtitle']) ? trim((string) $data['recipient_subtitle']) : null;

            if ($student) {
                $recipientName = $student->full_name;
                $recipientSubtitle = sprintf(
                    'NIS %s • %s',
                    $student->nis_local,
                    $student->educationProgram?->name ?? 'Warga Belajar',
                );
            } elseif ($tutor) {
                $recipientName = $tutor->displayName();
                $recipientSubtitle = sprintf(
                    'Pegawai %s%s',
                    $tutor->employee_number,
                    $tutor->nuptk ? " • NUPTK {$tutor->nuptk}" : '',
                );
            }

            [$classCode, $tagCode] = match ($data['letter_type']) {
                'mutasi_pindah' => ['421.9', 'MTS'],
                'tugas_tutor' => ['800', 'ST-PTK'],
                'undangan_resmi' => ['005', 'UND'],
                'keterangan_lulus' => ['421.9', 'SKK'],
                default => ['421.9', 'SK-WB'],
            };

            do {
                $rawSeq = $this->sequence->nextCode('SRT', $year, 4);
                $parts = explode('-', $rawSeq);
                $seq = end($parts);
                $letterNumber = "{$classCode}/{$seq}/{$tagCode}/PKBM/{$roman}/{$year}";
                $verificationCode = "KRS-SRT{$year}{$seq}";
            } while (
                OfficialLetter::query()->where('letter_number', $letterNumber)->exists()
                || DocumentVerification::query()->where('verification_code', $verificationCode)->exists()
            );

            $letter = OfficialLetter::query()->create([
                'letter_number' => $letterNumber,
                'letter_type' => $data['letter_type'],
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'recipient_student_id' => $student?->id,
                'recipient_tutor_id' => $tutor?->id,
                'recipient_name' => $recipientName !== '' ? $recipientName : 'Penerima Surat Resmi',
                'recipient_subtitle' => $recipientSubtitle,
                'subject' => trim($data['subject']),
                'purpose' => isset($data['purpose']) && trim((string) $data['purpose']) !== '' ? trim((string) $data['purpose']) : null,
                'body_notes' => isset($data['body_notes']) && trim((string) $data['body_notes']) !== '' ? trim((string) $data['body_notes']) : null,
                'destination_institution' => isset($data['destination_institution']) && trim((string) $data['destination_institution']) !== '' ? trim((string) $data['destination_institution']) : null,
                'event_or_effective_date' => $data['event_or_effective_date'] ?? null,
                'event_time_or_duration' => isset($data['event_time_or_duration']) && trim((string) $data['event_time_or_duration']) !== '' ? trim((string) $data['event_time_or_duration']) : null,
                'event_location' => isset($data['event_location']) && trim((string) $data['event_location']) !== '' ? trim((string) $data['event_location']) : null,
                'issued_date' => $issuedDate,
                'status' => 'terbit',
                'issued_by' => $actor->id,
            ]);

            $summary = [
                'Perihal' => $letter->subject,
                'Jenis Surat' => self::typeLabel($letter->letter_type),
                'Tanggal Terbit' => $issuedDate,
            ];
            if ($letter->purpose) {
                $summary['Keperluan'] = $letter->purpose;
            }

            $verification = DocumentVerification::query()->create([
                'verification_code' => $verificationCode,
                'document_type' => 'surat_resmi',
                'verifiable_type' => OfficialLetter::class,
                'verifiable_id' => $letter->id,
                'document_number' => $letterNumber,
                'holder_name' => $letter->recipient_name,
                'holder_identifier_masked' => $letter->recipient_subtitle,
                'summary_json' => $summary,
                'issued_at' => now(),
                'signer_name' => $profile?->headmaster_name ?? 'Ketua PKBM',
                'signer_role' => 'Ketua '.($profile?->short_name ?? 'PKBM Karsa Belajar'),
                'status' => 'valid',
            ]);

            $letter->update(['document_verification_id' => $verification->id]);

            return $letter->fresh(['verification', 'recipientStudent', 'recipientTutor']);
        });
    }

    public function revoke(OfficialLetter $letter, string $reason): OfficialLetter
    {
        return DB::transaction(function () use ($letter, $reason): OfficialLetter {
            $letter->loadMissing('verification');
            $cleanReason = trim($reason);

            $letter->update([
                'status' => 'dicabut',
                'revoked_reason' => $cleanReason,
            ]);

            if ($letter->verification) {
                $letter->verification->update([
                    'status' => 'dicabut',
                    'revoked_reason' => $cleanReason,
                ]);
            }

            return $letter->fresh(['verification']);
        });
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'aktif_belajar' => 'Surat Keterangan Aktif Belajar',
            'mutasi_pindah' => 'Surat Keterangan Mutasi / Pindah',
            'tugas_tutor' => 'Surat Tugas Pendidik / Tutor',
            'undangan_resmi' => 'Surat Undangan Resmi PKBM',
            'keterangan_lulus' => 'Surat Keterangan Kelulusan / Pengantar SKL',
            default => $type,
        };
    }
}

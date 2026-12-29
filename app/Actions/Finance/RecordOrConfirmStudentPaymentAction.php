<?php

namespace App\Actions\Finance;

use App\Models\DocumentVerification;
use App\Models\FinanceAccount;
use App\Models\InstitutionProfile;
use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\User;
use App\Services\PrivateDocumentService;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordOrConfirmStudentPaymentAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
        private readonly SequenceGeneratorService $sequence,
        private readonly PrivateDocumentService $privateDocuments,
    ) {}

    public function submitProofFromPortal(
        StudentInvoice $invoice,
        float $amount,
        string $paymentDate,
        string $paymentMethod,
        ?string $referenceNumber,
        UploadedFile $proofFile,
        User $actor,
        ?string $notes = null,
    ): StudentPayment {
        $cleanAmount = round($amount, 2);
        if ($cleanAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
            ]);
        }

        if (in_array($invoice->status, ['lunas', 'bebas_biaya', 'dibatalkan'], true)) {
            throw ValidationException::withMessages([
                'amount' => 'Tagihan ini tidak memerlukan pembayaran tambahan.',
            ]);
        }

        if ($cleanAmount > $invoice->remainingAmount()) {
            $maxLabel = 'Rp '.number_format($invoice->remainingAmount(), 0, ',', '.');
            throw ValidationException::withMessages([
                'amount' => "Nominal melebihi sisa tagihan yang belum dibayar ({$maxLabel}).",
            ]);
        }

        return DB::transaction(function () use (
            $invoice,
            $cleanAmount,
            $paymentDate,
            $paymentMethod,
            $referenceNumber,
            $proofFile,
            $actor,
            $notes,
        ): StudentPayment {
            $payment = StudentPayment::query()->create([
                'student_invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'payment_date' => $paymentDate,
                'amount' => $cleanAmount,
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber !== null && trim($referenceNumber) !== '' ? trim($referenceNumber) : null,
                'status' => 'menunggu_verifikasi',
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'submitted_by' => $actor->id,
            ]);

            $doc = $this->privateDocuments->storeUploadedFile(
                file: $proofFile,
                category: 'bukti_bayar',
                owner: $payment,
                uploader: $actor,
            );

            $payment->update(['proof_document_id' => $doc->id]);

            return $payment->fresh(['proofDocument', 'invoice']);
        });
    }

    public function recordAndConfirm(
        StudentInvoice $invoice,
        FinanceAccount $cashAccount,
        float $amount,
        string $paymentDate,
        string $paymentMethod,
        User $actor,
        ?string $referenceNumber = null,
        ?string $notes = null,
        ?UploadedFile $proofFile = null,
    ): StudentPayment {
        $cleanAmount = round($amount, 2);
        if ($cleanAmount <= 0.0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran wajib lebih besar dari Rp 0.',
            ]);
        }

        if (! $cashAccount->is_cash_account || $cashAccount->is_bop_cash) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Pembayaran iuran Warga Belajar wajib masuk ke akun Kas/Bank Operasional (bukan Rekening Khusus BOP).',
            ]);
        }

        return DB::transaction(function () use (
            $invoice,
            $cashAccount,
            $cleanAmount,
            $paymentDate,
            $paymentMethod,
            $actor,
            $referenceNumber,
            $notes,
            $proofFile,
        ): StudentPayment {
            $payment = StudentPayment::query()->create([
                'student_invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'cash_account_id' => $cashAccount->id,
                'payment_date' => $paymentDate,
                'amount' => $cleanAmount,
                'payment_method' => $paymentMethod,
                'reference_number' => $referenceNumber !== null && trim($referenceNumber) !== '' ? trim($referenceNumber) : null,
                'status' => 'menunggu_verifikasi',
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'submitted_by' => $actor->id,
            ]);

            if ($proofFile) {
                $doc = $this->privateDocuments->storeUploadedFile(
                    file: $proofFile,
                    category: 'bukti_bayar',
                    owner: $payment,
                    uploader: $actor,
                );
                $payment->update(['proof_document_id' => $doc->id]);
            }

            return $this->confirmPending($payment, $cashAccount, $actor);
        });
    }

    public function confirmPending(
        StudentPayment $payment,
        FinanceAccount $cashAccount,
        User $actor,
        ?string $notes = null,
    ): StudentPayment {
        if (! $cashAccount->is_cash_account || $cashAccount->is_bop_cash) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Pilih akun Kas/Bank Operasional yang sah untuk penerimaan iuran Warga Belajar.',
            ]);
        }

        $receivableAccount = FinanceAccount::query()->where('code', '1201')->firstOrFail();
        $profile = InstitutionProfile::query()->first();

        return DB::transaction(function () use ($payment, $cashAccount, $actor, $notes, $receivableAccount, $profile): StudentPayment {
            $lockedPayment = StudentPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses sebelumnya.',
                ]);
            }

            $lockedInvoice = StudentInvoice::query()
                ->with(['student.educationProgram'])
                ->lockForUpdate()
                ->findOrFail($lockedPayment->student_invoice_id);

            $payAmount = round((float) $lockedPayment->amount, 2);
            $remaining = $lockedInvoice->remainingAmount();

            if ($payAmount > $remaining) {
                $remLabel = 'Rp '.number_format($remaining, 0, ',', '.');
                throw ValidationException::withMessages([
                    'amount' => "Nominal pembayaran melebihi sisa tagihan {$lockedInvoice->invoice_number} ({$remLabel}).",
                ]);
            }

            $yearPart = $lockedPayment->payment_date->format('Y');
            do {
                $receiptNumber = $this->sequence->nextCode('KWT', $yearPart, 4);
                $verificationCode = 'KRS-'.str_replace('-', '', $receiptNumber);
            } while (
                StudentPayment::query()->where('receipt_number', $receiptNumber)->exists()
                || DocumentVerification::query()->where('verification_code', $verificationCode)->exists()
            );

            $entry = $this->journal->post(
                entryDate: $lockedPayment->payment_date->toDateString(),
                referenceType: 'pembayaran_wb',
                description: "Penerimaan {$receiptNumber} ({$lockedInvoice->invoice_number}) — {$lockedInvoice->student?->full_name}",
                lines: [
                    [
                        'account_id' => $cashAccount->id,
                        'debit' => $payAmount,
                        'credit' => 0.0,
                        'memo' => "Kas masuk {$receiptNumber} ({$lockedPayment->payment_method})",
                    ],
                    [
                        'account_id' => $receivableAccount->id,
                        'debit' => 0.0,
                        'credit' => $payAmount,
                        'memo' => "Pelunasan piutang {$lockedInvoice->invoice_number}",
                    ],
                ],
                actor: $actor,
                academicYearId: $lockedInvoice->academic_year_id,
                sourceType: StudentPayment::class,
                sourceId: $lockedPayment->id,
            );

            $newPaid = round((float) $lockedInvoice->paid_amount + $payAmount, 2);
            $newStatus = $newPaid >= (float) $lockedInvoice->net_amount ? 'lunas' : 'sebagian';

            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            $summary = [
                'Tagihan' => $lockedInvoice->title,
                'Nomor Tagihan' => $lockedInvoice->invoice_number,
                'Nominal Dibayar' => 'Rp '.number_format($payAmount, 0, ',', '.'),
                'Status Tagihan' => $newStatus === 'lunas' ? 'LUNAS' : 'Dibayar Sebagian',
            ];
            if ($lockedInvoice->scholarship_public_label) {
                $summary['Program Keringanan'] = $lockedInvoice->scholarship_public_label;
            }

            $verification = DocumentVerification::query()->create([
                'verification_code' => $verificationCode,
                'document_type' => 'kuitansi',
                'verifiable_type' => StudentPayment::class,
                'verifiable_id' => $lockedPayment->id,
                'document_number' => $receiptNumber,
                'holder_name' => $lockedInvoice->student?->full_name ?? '-',
                'holder_identifier_masked' => sprintf(
                    'NIS %s • %s',
                    $lockedInvoice->student?->nis_local ?? '-',
                    $lockedInvoice->student?->educationProgram?->name ?? '-',
                ),
                'summary_json' => $summary,
                'issued_at' => now(),
                'signer_name' => $profile?->treasurer_name ?: ($actor->name ?? 'Bendahara PKBM'),
                'signer_role' => 'Bendahara '.($profile?->short_name ?? 'PKBM Karsa Belajar'),
                'status' => 'valid',
            ]);

            $lockedPayment->update([
                'receipt_number' => $receiptNumber,
                'cash_account_id' => $cashAccount->id,
                'status' => 'sah',
                'journal_entry_id' => $entry->id,
                'document_verification_id' => $verification->id,
                'received_by' => $actor->id,
                'verified_at' => now(),
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $lockedPayment->notes,
            ]);

            return $lockedPayment->fresh(['invoice', 'cashAccount', 'verification', 'journalEntry', 'proofDocument']);
        });
    }

    public function rejectPending(StudentPayment $payment, string $reason, User $actor): StudentPayment
    {
        return DB::transaction(function () use ($payment, $reason, $actor): StudentPayment {
            $locked = StudentPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'payment' => 'Hanya bukti pembayaran berstatus Menunggu Verifikasi yang dapat ditolak.',
                ]);
            }

            $locked->update([
                'status' => 'ditolak',
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => trim($reason),
            ]);

            return $locked->fresh();
        });
    }
}

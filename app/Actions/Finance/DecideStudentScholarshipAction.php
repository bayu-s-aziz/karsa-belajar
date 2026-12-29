<?php

namespace App\Actions\Finance;

use App\Models\FinanceAccount;
use App\Models\StudentInvoice;
use App\Models\StudentScholarship;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DecideStudentScholarshipAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
    ) {}

    /**
     * @return array{scholarship: StudentScholarship, applied_invoices_count: int}
     */
    public function decide(
        StudentScholarship $scholarship,
        string $decision,
        ?string $approvalNotes,
        User $approver,
        bool $applyToOpenInvoices = true,
    ): array {
        if (! in_array($decision, ['disetujui', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan persetujuan beasiswa harus disetujui atau ditolak.',
            ]);
        }

        return DB::transaction(function () use ($scholarship, $decision, $approvalNotes, $approver, $applyToOpenInvoices): array {
            $locked = StudentScholarship::query()->lockForUpdate()->findOrFail($scholarship->id);

            $locked->update([
                'status' => $decision,
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'approval_notes' => $approvalNotes !== null && trim($approvalNotes) !== '' ? trim($approvalNotes) : null,
            ]);

            $appliedCount = 0;

            if ($decision === 'disetujui' && $applyToOpenInvoices) {
                $openInvoices = StudentInvoice::query()
                    ->where('student_id', $locked->student_id)
                    ->where('academic_year_id', $locked->academic_year_id)
                    ->whereIn('status', ['belum_bayar', 'sebagian'])
                    ->when($locked->fee_component_id !== null, fn ($q) => $q->where('fee_component_id', $locked->fee_component_id))
                    ->get();

                foreach ($openInvoices as $invoice) {
                    $updated = $this->applyToInvoice($locked, $invoice, $approver);
                    if ($updated->student_scholarship_id === $locked->id) {
                        $appliedCount++;
                    }
                }
            }

            return [
                'scholarship' => $locked->fresh(['student', 'approver']),
                'applied_invoices_count' => $appliedCount,
            ];
        });
    }

    public function applyToInvoice(
        StudentScholarship $scholarship,
        StudentInvoice $invoice,
        User $actor,
    ): StudentInvoice {
        if ($scholarship->status !== 'disetujui') {
            throw ValidationException::withMessages([
                'scholarship' => 'Hanya beasiswa yang sudah disetujui Ketua PKBM yang dapat diterapkan pada tagihan.',
            ]);
        }

        $receivableAccount = FinanceAccount::query()->where('code', '1201')->firstOrFail();
        $scholarshipExpenseAccount = FinanceAccount::query()->where('code', '5101')->firstOrFail();

        return DB::transaction(function () use ($scholarship, $invoice, $actor, $receivableAccount, $scholarshipExpenseAccount): StudentInvoice {
            $lockedInvoice = StudentInvoice::query()->with('student')->lockForUpdate()->findOrFail($invoice->id);

            if ($lockedInvoice->student_id !== $scholarship->student_id) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan bukan milik Warga Belajar penerima beasiswa ini.',
                ]);
            }

            if (in_array($lockedInvoice->status, ['dibatalkan', 'lunas', 'bebas_biaya'], true)) {
                return $lockedInvoice;
            }

            $gross = (float) $lockedInvoice->gross_amount;
            $currentDiscount = (float) $lockedInvoice->discount_amount;
            $remainingUnpaid = $lockedInvoice->remainingAmount();

            $targetDiscount = $scholarship->calculateDiscount($gross);
            $deltaDiscount = round(min($remainingUnpaid, max(0.0, $targetDiscount - $currentDiscount)), 2);

            if ($deltaDiscount <= 0.0) {
                return $lockedInvoice;
            }

            $this->journal->post(
                entryDate: now()->toDateString(),
                referenceType: 'penyesuaian_beasiswa',
                description: "Penerapan {$scholarship->public_friendly_label} pada {$lockedInvoice->invoice_number} — {$lockedInvoice->student?->full_name}",
                lines: [
                    [
                        'account_id' => $scholarshipExpenseAccount->id,
                        'debit' => $deltaDiscount,
                        'credit' => 0.0,
                        'memo' => "Penyesuaian {$scholarship->public_friendly_label} ({$lockedInvoice->invoice_number})",
                    ],
                    [
                        'account_id' => $receivableAccount->id,
                        'debit' => 0.0,
                        'credit' => $deltaDiscount,
                        'memo' => "Pengurangan piutang {$lockedInvoice->invoice_number}",
                    ],
                ],
                actor: $actor,
                academicYearId: $lockedInvoice->academic_year_id,
                sourceType: StudentInvoice::class,
                sourceId: $lockedInvoice->id,
            );

            $newDiscount = round($currentDiscount + $deltaDiscount, 2);
            $newNet = round(max(0.0, $gross - $newDiscount), 2);
            $paid = (float) $lockedInvoice->paid_amount;

            $newStatus = match (true) {
                $newNet <= 0.0 && $paid <= 0.0 => 'bebas_biaya',
                $paid >= $newNet => 'lunas',
                $paid > 0.0 => 'sebagian',
                default => 'belum_bayar',
            };

            $lockedInvoice->update([
                'student_scholarship_id' => $scholarship->id,
                'scholarship_public_label' => $scholarship->public_friendly_label,
                'discount_amount' => $newDiscount,
                'net_amount' => $newNet,
                'status' => $newStatus,
            ]);

            return $lockedInvoice->fresh(['scholarship']);
        });
    }
}

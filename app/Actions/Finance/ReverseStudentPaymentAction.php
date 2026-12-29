<?php

namespace App\Actions\Finance;

use App\Models\StudentInvoice;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReverseStudentPaymentAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
    ) {}

    public function execute(StudentPayment $payment, string $reason, User $actor): StudentPayment
    {
        return DB::transaction(function () use ($payment, $reason, $actor): StudentPayment {
            $lockedPayment = StudentPayment::query()
                ->with(['journalEntry', 'verification'])
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'sah') {
                throw ValidationException::withMessages([
                    'reversal_reason' => 'Hanya pembayaran berstatus Sah yang dapat dibatalkan dengan jurnal pembalik.',
                ]);
            }

            $lockedInvoice = StudentInvoice::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->student_invoice_id);

            if ($lockedPayment->journalEntry) {
                $this->journal->reverse($lockedPayment->journalEntry, $reason, $actor);
            }

            $newPaid = round(max(0.0, (float) $lockedInvoice->paid_amount - (float) $lockedPayment->amount), 2);
            $newStatus = match (true) {
                (float) $lockedInvoice->net_amount <= 0.0 => 'bebas_biaya',
                $newPaid >= (float) $lockedInvoice->net_amount => 'lunas',
                $newPaid > 0.0 => 'sebagian',
                default => 'belum_bayar',
            };

            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            $lockedPayment->update([
                'status' => 'dibatalkan',
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
                'reversal_reason' => trim($reason),
            ]);

            if ($lockedPayment->verification) {
                $lockedPayment->verification->update([
                    'status' => 'dicabut',
                    'revoked_reason' => trim($reason),
                ]);
            }

            return $lockedPayment->fresh(['invoice', 'verification']);
        });
    }
}

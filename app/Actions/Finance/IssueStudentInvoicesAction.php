<?php

namespace App\Actions\Finance;

use App\Models\AcademicYear;
use App\Models\FeeComponent;
use App\Models\FinanceAccount;
use App\Models\Student;
use App\Models\StudentInvoice;
use App\Models\StudentScholarship;
use App\Models\User;
use App\Services\SequenceGeneratorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IssueStudentInvoicesAction
{
    public function __construct(
        private readonly PostBalancedJournalAction $journal,
        private readonly SequenceGeneratorService $sequence,
    ) {}

    /**
     * @param  list<int>  $studentIds
     * @return list<StudentInvoice>
     */
    public function execute(
        AcademicYear $academicYear,
        array $studentIds,
        string $title,
        ?string $periodLabel,
        string $dueDate,
        float $grossAmount,
        User $actor,
        ?FeeComponent $feeComponent = null,
        ?string $notes = null,
        ?string $issueDate = null,
    ): array {
        $gross = round($grossAmount, 2);
        if ($gross < 0.0) {
            throw ValidationException::withMessages([
                'gross_amount' => 'Nominal tagihan bruto tidak boleh negatif.',
            ]);
        }

        $receivableAccount = FinanceAccount::query()->where('code', '1201')->firstOrFail();
        $scholarshipExpenseAccount = FinanceAccount::query()->where('code', '5101')->firstOrFail();
        $tuitionIncomeAccount = FinanceAccount::query()->where('code', '4101')->firstOrFail();

        return DB::transaction(function () use (
            $academicYear,
            $studentIds,
            $title,
            $periodLabel,
            $dueDate,
            $gross,
            $actor,
            $feeComponent,
            $notes,
            $issueDate,
            $receivableAccount,
            $scholarshipExpenseAccount,
            $tuitionIncomeAccount,
        ): array {
            $students = Student::query()
                ->whereIn('id', $studentIds)
                ->where('status', 'aktif')
                ->orderBy('full_name')
                ->get();

            if ($students->isEmpty()) {
                throw ValidationException::withMessages([
                    'student_ids' => 'Tidak ada Warga Belajar aktif yang dipilih untuk penerbitan tagihan.',
                ]);
            }

            $approvedScholarships = StudentScholarship::query()
                ->whereIn('student_id', $students->pluck('id'))
                ->where('academic_year_id', $academicYear->id)
                ->where('status', 'disetujui')
                ->get()
                ->groupBy('student_id');

            $entryDate = $issueDate ?: now()->toDateString();
            $yearPart = date('Y', strtotime($entryDate));
            $issued = [];

            foreach ($students as $student) {
                $studentGrants = $approvedScholarships->get($student->id, collect());
                /** @var StudentScholarship|null $scholarship */
                $scholarship = $feeComponent
                    ? ($studentGrants->firstWhere('fee_component_id', $feeComponent->id)
                        ?? $studentGrants->firstWhere('fee_component_id', null))
                    : $studentGrants->firstWhere('fee_component_id', null) ?? $studentGrants->first();

                $discount = $scholarship ? $scholarship->calculateDiscount($gross) : 0.0;
                $net = round(max(0.0, $gross - $discount), 2);
                $status = $net <= 0.0 ? 'bebas_biaya' : 'belum_bayar';

                do {
                    $invoiceNumber = $this->sequence->nextCode('INV', $yearPart, 4);
                } while (StudentInvoice::query()->where('invoice_number', $invoiceNumber)->exists());

                $invoice = StudentInvoice::query()->create([
                    'invoice_number' => $invoiceNumber,
                    'student_id' => $student->id,
                    'academic_year_id' => $academicYear->id,
                    'fee_component_id' => $feeComponent?->id,
                    'student_scholarship_id' => $discount > 0.0 ? $scholarship?->id : null,
                    'title' => trim($title),
                    'period_label' => $periodLabel !== null && trim($periodLabel) !== '' ? trim($periodLabel) : null,
                    'due_date' => $dueDate,
                    'gross_amount' => $gross,
                    'discount_amount' => $discount,
                    'scholarship_public_label' => $discount > 0.0 ? $scholarship?->public_friendly_label : null,
                    'net_amount' => $net,
                    'paid_amount' => 0.00,
                    'status' => $status,
                    'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                    'issued_by' => $actor->id,
                ]);

                if ($gross > 0.0) {
                    $lines = [];
                    if ($net > 0.0) {
                        $lines[] = [
                            'account_id' => $receivableAccount->id,
                            'debit' => $net,
                            'credit' => 0.0,
                            'memo' => "Piutang {$invoiceNumber} — {$student->full_name}",
                        ];
                    }
                    if ($discount > 0.0) {
                        $lines[] = [
                            'account_id' => $scholarshipExpenseAccount->id,
                            'debit' => $discount,
                            'credit' => 0.0,
                            'memo' => ($scholarship?->public_friendly_label ?? 'Beasiswa PKBM')." ({$invoiceNumber})",
                        ];
                    }
                    $lines[] = [
                        'account_id' => $tuitionIncomeAccount->id,
                        'debit' => 0.0,
                        'credit' => $gross,
                        'memo' => "Pengakuan kontribusi {$title} ({$invoiceNumber})",
                    ];

                    $entry = $this->journal->post(
                        entryDate: $entryDate,
                        referenceType: 'tagihan_wb',
                        description: "Penerbitan Tagihan {$invoiceNumber} — {$student->full_name} ({$title})",
                        lines: $lines,
                        actor: $actor,
                        academicYearId: $academicYear->id,
                        sourceType: StudentInvoice::class,
                        sourceId: $invoice->id,
                    );

                    $invoice->update(['journal_entry_id' => $entry->id]);
                }

                $issued[] = $invoice->fresh(['student', 'scholarship', 'journalEntry']);
            }

            return $issued;
        });
    }
}

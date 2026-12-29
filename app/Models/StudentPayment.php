<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class StudentPayment extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'receipt_number',
        'student_invoice_id',
        'student_id',
        'cash_account_id',
        'payment_date',
        'amount',
        'payment_method',
        'reference_number',
        'status',
        'proof_document_id',
        'journal_entry_id',
        'document_verification_id',
        'notes',
        'submitted_by',
        'received_by',
        'verified_at',
        'reversed_by',
        'reversed_at',
        'reversal_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pembayaran_wb')
            ->logOnly(['receipt_number', 'amount', 'payment_method', 'status', 'reversal_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => 'Pembayaran '.($this->receipt_number ?: "#{$this->id}")." ({$event})");
    }

    /**
     * @return BelongsTo<StudentInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentInvoice::class, 'student_invoice_id');
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<FinanceAccount, $this>
     */
    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(FinanceAccount::class, 'cash_account_id');
    }

    /**
     * @return BelongsTo<PrivateDocument, $this>
     */
    public function proofDocument(): BelongsTo
    {
        return $this->belongsTo(PrivateDocument::class, 'proof_document_id');
    }

    /**
     * @return BelongsTo<JournalEntry, $this>
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * @return BelongsTo<DocumentVerification, $this>
     */
    public function verification(): BelongsTo
    {
        return $this->belongsTo(DocumentVerification::class, 'document_verification_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }
}

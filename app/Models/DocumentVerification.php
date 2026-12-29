<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DocumentVerification extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'verification_code',
        'document_type',
        'verifiable_type',
        'verifiable_id',
        'document_number',
        'holder_name',
        'holder_identifier_masked',
        'summary_json',
        'issued_at',
        'signer_name',
        'signer_role',
        'status',
        'revoked_reason',
        'scan_count',
        'last_scanned_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'summary_json' => 'array',
            'issued_at' => 'datetime',
            'last_scanned_at' => 'datetime',
            'scan_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('verifikasi_dokumen')
            ->logOnly(['verification_code', 'document_number', 'status', 'revoked_reason'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Verifikasi dokumen {$this->document_number} ({$event})");
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class InstitutionProfile extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'short_name',
        'tagline',
        'npsn',
        'sk_pendirian_number',
        'sk_pendirian_date',
        'operational_permit_number',
        'operational_permit_valid_until',
        'accreditation_grade',
        'accreditation_sk_number',
        'accreditation_valid_until',
        'headmaster_name',
        'headmaster_nip_nuptk',
        'treasurer_name',
        'operator_name',
        'history_html',
        'vision_text',
        'missions_json',
        'address',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'latitude',
        'longitude',
        'map_embed_url',
        'phone',
        'whatsapp_number',
        'email',
        'service_hours',
        'social_links_json',
        'letterhead_institution_parent',
        'letterhead_subtitle',
        'letterhead_footer_text',
        'logo_public_path',
        'hero_title',
        'hero_subtitle',
        'hero_banner_public_path',
        'headmaster_signature_document_id',
        'institution_stamp_document_id',
        'ppdb_is_open',
        'ppdb_active_wave_label',
        'ppdb_period_label',
        'ppdb_information_html',
        'seo_default_title',
        'seo_default_description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sk_pendirian_date' => 'date',
            'operational_permit_valid_until' => 'date',
            'accreditation_valid_until' => 'date',
            'missions_json' => 'array',
            'social_links_json' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'ppdb_is_open' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('profil_lembaga')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Profil lembaga {$this->name} ({$event})");
    }

    /**
     * @return BelongsTo<PrivateDocument, $this>
     */
    public function headmasterSignature(): BelongsTo
    {
        return $this->belongsTo(PrivateDocument::class, 'headmaster_signature_document_id');
    }

    /**
     * @return BelongsTo<PrivateDocument, $this>
     */
    public function institutionStamp(): BelongsTo
    {
        return $this->belongsTo(PrivateDocument::class, 'institution_stamp_document_id');
    }
}

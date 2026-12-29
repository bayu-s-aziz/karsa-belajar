<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CmsCategory extends Model
{
    use LogsActivity;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'type',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $event): string => "Kategori CMS {$this->name} ({$event})");
    }

    /**
     * @return HasMany<CmsPost, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(CmsPost::class, 'category_id');
    }

    /**
     * @return HasMany<CmsDownload, $this>
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(CmsDownload::class, 'category_id');
    }

    /**
     * @return HasMany<CmsFaq, $this>
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(CmsFaq::class, 'category_id');
    }
}

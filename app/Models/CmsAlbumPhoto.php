<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsAlbumPhoto extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'album_id',
        'photo_public_path',
        'caption',
        'alt_text',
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

    /**
     * @return BelongsTo<CmsAlbum, $this>
     */
    public function album(): BelongsTo
    {
        return $this->belongsTo(CmsAlbum::class, 'album_id');
    }
}

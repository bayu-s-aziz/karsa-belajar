<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsAlbum;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class GalleryPageController extends Controller
{
    public function __invoke(): Response
    {
        $albums = CmsAlbum::query()
            ->where('is_published', true)
            ->with(['category:id,name', 'photos'])
            ->orderByDesc('event_date')
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (CmsAlbum $album): array => [
                'id' => $album->id,
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description,
                'event_date' => $album->event_date->toDateString(),
                'category_name' => $album->category?->name,
                'cover_url' => $album->cover_public_path
                    ? Storage::disk('public')->url($album->cover_public_path)
                    : ($album->photos->first() ? Storage::disk('public')->url($album->photos->first()->photo_public_path) : null),
                'photos' => $album->photos->map(static fn ($photo): array => [
                    'id' => $photo->id,
                    'url' => Storage::disk('public')->url($photo->photo_public_path),
                    'caption' => $photo->caption,
                    'alt_text' => $photo->alt_text,
                ])->all(),
            ]);

        return Inertia::render('public/Gallery/Index', [
            'albums' => $albums,
        ]);
    }
}

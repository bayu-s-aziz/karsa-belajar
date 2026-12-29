<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\CmsAlbum;
use App\Models\CmsAlbumPhoto;
use App\Models\CmsCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CmsAlbumController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-cms');

        $albums = CmsAlbum::query()
            ->with(['category:id,name', 'photos'])
            ->orderByDesc('event_date')
            ->get()
            ->map(static fn (CmsAlbum $album): array => [
                'id' => $album->id,
                'category_id' => $album->category_id,
                'category_name' => $album->category?->name ?? 'Kegiatan',
                'title' => $album->title,
                'slug' => $album->slug,
                'description' => $album->description ?? '',
                'event_date' => $album->event_date->toDateString(),
                'is_published' => $album->is_published,
                'sort_order' => $album->sort_order,
                'photos' => $album->photos->map(static fn (CmsAlbumPhoto $photo): array => [
                    'id' => $photo->id,
                    'url' => Storage::disk('public')->url($photo->photo_public_path),
                    'caption' => $photo->caption ?? '',
                    'alt_text' => $photo->alt_text,
                    'sort_order' => $photo->sort_order,
                ])->all(),
            ]);

        $categories = CmsCategory::query()
            ->where('type', 'galeri')
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        return Inertia::render('admin/Cms/Albums', [
            'albums' => $albums,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:cms_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:cms_albums,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['title']).'-'.Str::lower(Str::random(4));

        CmsAlbum::query()->create($validated);

        return back()->with('success', 'Album galeri berhasil dibuat.');
    }

    public function update(Request $request, CmsAlbum $album): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:cms_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('cms_albums', 'slug')->ignore($album->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'event_date' => ['required', 'date'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $album->update($validated);

        return back()->with('success', 'Album galeri berhasil diperbarui.');
    }

    public function destroy(CmsAlbum $album): RedirectResponse
    {
        Gate::authorize('manage-cms');

        foreach ($album->photos as $photo) {
            Storage::disk('public')->delete($photo->photo_public_path);
        }

        if ($album->cover_public_path) {
            Storage::disk('public')->delete($album->cover_public_path);
        }

        $album->delete();

        return back()->with('success', 'Album galeri beserta seluruh fotonya berhasil dihapus.');
    }

    public function storePhoto(Request $request, CmsAlbum $album): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'photo_file' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:220'],
            'alt_text' => ['required', 'string', 'max:220'],
        ]);

        $path = $request->file('photo_file')->store('gallery', 'public');
        $sortOrder = (int) $album->photos()->max('sort_order') + 1;

        $album->photos()->create([
            'photo_public_path' => $path,
            'caption' => $validated['caption'] ?? null,
            'alt_text' => $validated['alt_text'],
            'sort_order' => $sortOrder,
        ]);

        if (! $album->cover_public_path) {
            $album->update(['cover_public_path' => $path]);
        }

        return back()->with('success', 'Foto berhasil ditambahkan ke album.');
    }

    public function destroyPhoto(CmsAlbumPhoto $photo): RedirectResponse
    {
        Gate::authorize('manage-cms');

        Storage::disk('public')->delete($photo->photo_public_path);
        $photo->delete();

        return back()->with('success', 'Foto berhasil dihapus dari album.');
    }
}

<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CmsCategoryController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-cms');

        $categories = CmsCategory::query()
            ->withCount(['posts', 'downloads', 'faqs'])
            ->orderBy('type')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (CmsCategory $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'type' => $category->type,
                'sort_order' => $category->sort_order,
                'usage_count' => (int) ($category->posts_count + $category->downloads_count + $category->faqs_count),
            ]);

        return Inertia::render('admin/Cms/Categories', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:cms_categories,slug'],
            'type' => ['required', 'string', 'in:berita,pengumuman,galeri,unduhan,faq'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['name'].'-'.$validated['type']);

        CmsCategory::query()->create($validated);

        return back()->with('success', 'Kategori konten berhasil ditambahkan.');
    }

    public function update(Request $request, CmsCategory $category): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('cms_categories', 'slug')->ignore($category->id)],
            'type' => ['required', 'string', 'in:berita,pengumuman,galeri,unduhan,faq'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $category->update($validated);

        return back()->with('success', 'Kategori konten berhasil diperbarui.');
    }

    public function destroy(CmsCategory $category): RedirectResponse
    {
        Gate::authorize('manage-cms');

        if ($category->posts()->exists() || $category->downloads()->exists()) {
            return back()->with('error', 'Kategori masih digunakan oleh artikel atau berkas unduhan.');
        }

        $category->delete();

        return back()->with('success', 'Kategori konten berhasil dihapus.');
    }
}

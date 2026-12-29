<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsPost;
use App\Services\HtmlSanitizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CmsPostController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-cms');

        $search = trim((string) $request->string('cari', ''));
        $status = trim((string) $request->string('status', ''));
        $type = trim((string) $request->string('jenis', ''));

        $posts = CmsPost::query()
            ->with(['category:id,name', 'author:id,name'])
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when(in_array($status, ['draft', 'terbit', 'arsip'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($type, ['berita', 'pengumuman'], true), fn ($q) => $q->where('type', $type))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString()
            ->through(static fn (CmsPost $post): array => [
                'id' => $post->id,
                'category_id' => $post->category_id,
                'category_name' => $post->category?->name ?? '-',
                'author_name' => $post->author?->name ?? '-',
                'title' => $post->title,
                'slug' => $post->slug,
                'type' => $post->type,
                'excerpt' => $post->excerpt,
                'content_html' => $post->content_html,
                'status' => $post->status,
                'is_pinned' => $post->is_pinned,
                'published_at' => $post->published_at?->format('Y-m-d\TH:i') ?? '',
                'views_count' => $post->views_count,
                'meta_title' => $post->meta_title ?? '',
                'meta_description' => $post->meta_description ?? '',
                'thumbnail_url' => $post->thumbnail_public_path ? Storage::disk('public')->url($post->thumbnail_public_path) : null,
            ]);

        $categories = CmsCategory::query()
            ->whereIn('type', ['berita', 'pengumuman'])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'type']);

        return Inertia::render('admin/Cms/Posts', [
            'posts' => $posts,
            'categories' => $categories,
            'filters' => [
                'cari' => $search,
                'status' => $status,
                'jenis' => $type,
            ],
        ]);
    }

    public function store(Request $request, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:cms_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'unique:cms_posts,slug'],
            'type' => ['required', 'string', 'in:berita,pengumuman'],
            'excerpt' => ['required', 'string', 'max:500'],
            'content_html' => ['required', 'string'],
            'status' => ['required', 'string', 'in:draft,terbit,arsip'],
            'is_pinned' => ['required', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['title']).'-'.Str::lower(Str::random(4));
        $validated['content_html'] = $sanitizer->sanitize($validated['content_html']);
        $validated['author_id'] = $request->user()->id;

        if ($validated['status'] === 'terbit' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        if ($request->hasFile('thumbnail_file')) {
            $validated['thumbnail_public_path'] = $request->file('thumbnail_file')->store('posts', 'public');
        }
        unset($validated['thumbnail_file']);

        CmsPost::query()->create($validated);

        return back()->with('success', 'Artikel berhasil disimpan.');
    }

    public function update(Request $request, CmsPost $post, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:cms_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', Rule::unique('cms_posts', 'slug')->ignore($post->id)],
            'type' => ['required', 'string', 'in:berita,pengumuman'],
            'excerpt' => ['required', 'string', 'max:500'],
            'content_html' => ['required', 'string'],
            'status' => ['required', 'string', 'in:draft,terbit,arsip'],
            'is_pinned' => ['required', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        $validated['content_html'] = $sanitizer->sanitize($validated['content_html']);

        if ($validated['status'] === 'terbit' && empty($validated['published_at'])) {
            $validated['published_at'] = $post->published_at ?? now();
        }

        if ($request->hasFile('thumbnail_file')) {
            if ($post->thumbnail_public_path) {
                Storage::disk('public')->delete($post->thumbnail_public_path);
            }
            $validated['thumbnail_public_path'] = $request->file('thumbnail_file')->store('posts', 'public');
        }
        unset($validated['thumbnail_file']);

        $post->update($validated);

        return back()->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(CmsPost $post): RedirectResponse
    {
        Gate::authorize('manage-cms');

        if ($post->thumbnail_public_path) {
            Storage::disk('public')->delete($post->thumbnail_public_path);
        }

        $post->delete();

        return back()->with('success', 'Artikel berhasil dihapus.');
    }
}

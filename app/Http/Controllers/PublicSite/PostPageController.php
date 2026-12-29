<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PostPageController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('cari', ''));
        $type = trim((string) $request->string('jenis', ''));
        $categorySlug = trim((string) $request->string('kategori', ''));

        $posts = CmsPost::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->when(in_array($type, ['berita', 'pengumuman'], true), fn ($query) => $query->where('type', $type))
            ->when($categorySlug !== '', function ($query) use ($categorySlug): void {
                $query->whereHas('category', fn ($sub) => $sub->where('slug', $categorySlug));
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString()
            ->through(static fn (CmsPost $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'type' => $post->type,
                'excerpt' => $post->excerpt,
                'is_pinned' => $post->is_pinned,
                'published_at' => $post->published_at?->toIso8601String(),
                'views_count' => $post->views_count,
                'thumbnail_url' => $post->thumbnail_public_path ? Storage::disk('public')->url($post->thumbnail_public_path) : null,
                'category' => $post->category ? [
                    'name' => $post->category->name,
                    'slug' => $post->category->slug,
                ] : null,
                'author_name' => $post->author?->name,
            ]);

        $categories = CmsCategory::query()
            ->whereIn('type', ['berita', 'pengumuman'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'type']);

        return Inertia::render('public/Posts/Index', [
            'posts' => $posts,
            'categories' => $categories,
            'filters' => [
                'cari' => $search,
                'jenis' => $type,
                'kategori' => $categorySlug,
            ],
        ]);
    }

    public function show(CmsPost $post): Response
    {
        if ($post->status !== 'terbit' || ($post->published_at !== null && $post->published_at->isFuture())) {
            abort(404);
        }

        $post->increment('views_count');
        $post->load(['category:id,name,slug', 'author:id,name']);

        $related = CmsPost::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->with('category:id,name,slug')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(static fn (CmsPost $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'type' => $item->type,
                'published_at' => $item->published_at?->toIso8601String(),
                'category_name' => $item->category?->name,
            ]);

        return Inertia::render('public/Posts/Show', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'type' => $post->type,
                'excerpt' => $post->excerpt,
                'content_html' => $post->content_html,
                'is_pinned' => $post->is_pinned,
                'published_at' => $post->published_at?->toIso8601String(),
                'views_count' => $post->views_count,
                'thumbnail_url' => $post->thumbnail_public_path ? Storage::disk('public')->url($post->thumbnail_public_path) : null,
                'meta_title' => $post->meta_title ?: $post->title,
                'meta_description' => $post->meta_description ?: $post->excerpt,
                'category' => $post->category ? [
                    'name' => $post->category->name,
                    'slug' => $post->category->slug,
                ] : null,
                'author_name' => $post->author?->name,
            ],
            'relatedPosts' => $related,
        ]);
    }
}

<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsDownload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadPageController extends Controller
{
    public function index(Request $request): Response
    {
        $categorySlug = trim((string) $request->string('kategori', ''));

        $downloads = CmsDownload::query()
            ->where('is_published', true)
            ->with('category:id,name,slug')
            ->when($categorySlug !== '', function ($query) use ($categorySlug): void {
                $query->whereHas('category', fn ($sub) => $sub->where('slug', $categorySlug));
            })
            ->orderByDesc('created_at')
            ->get()
            ->map(static fn (CmsDownload $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'description' => $item->description,
                'original_filename' => $item->original_filename,
                'file_size_bytes' => $item->file_size_bytes,
                'mime_type' => $item->mime_type,
                'download_count' => $item->download_count,
                'category_name' => $item->category?->name,
                'updated_at' => $item->updated_at?->toIso8601String(),
                'download_url' => route('public.downloads.file', ['download' => $item->slug]),
            ]);

        $categories = CmsCategory::query()
            ->where('type', 'unduhan')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('public/Downloads/Index', [
            'downloads' => $downloads,
            'categories' => $categories,
            'activeCategory' => $categorySlug,
        ]);
    }

    public function download(CmsDownload $download): StreamedResponse
    {
        if (! $download->is_published || ! Storage::disk('public')->exists($download->file_public_path)) {
            abort(404, 'Berkas unduhan tidak tersedia.');
        }

        $download->increment('download_count');

        return Storage::disk('public')->download(
            $download->file_public_path,
            $download->original_filename,
            ['Content-Type' => $download->mime_type],
        );
    }
}

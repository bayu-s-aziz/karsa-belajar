<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsDownload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CmsDownloadController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-cms');

        $downloads = CmsDownload::query()
            ->with('category:id,name')
            ->latest()
            ->get()
            ->map(static fn (CmsDownload $item): array => [
                'id' => $item->id,
                'category_id' => $item->category_id,
                'category_name' => $item->category?->name ?? '-',
                'title' => $item->title,
                'slug' => $item->slug,
                'description' => $item->description ?? '',
                'original_filename' => $item->original_filename,
                'file_size_bytes' => $item->file_size_bytes,
                'download_count' => $item->download_count,
                'is_published' => $item->is_published,
                'download_url' => route('public.downloads.file', ['download' => $item->slug]),
            ]);

        $categories = CmsCategory::query()
            ->where('type', 'unduhan')
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        return Inertia::render('admin/Cms/Downloads', [
            'downloads' => $downloads,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:cms_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', 'unique:cms_downloads,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
            'document_file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg', 'max:10240'],
        ]);

        $file = $request->file('document_file');
        $path = $file->store('downloads', 'public');

        CmsDownload::query()->create([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'slug' => ($validated['slug'] ?? null) ?: Str::slug($validated['title']).'-'.Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'file_public_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'file_size_bytes' => (int) $file->getSize(),
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'is_published' => $validated['is_published'],
        ]);

        return back()->with('success', 'Berkas unduhan publik berhasil diunggah.');
    }

    public function update(Request $request, CmsDownload $download): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:cms_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('cms_downloads', 'slug')->ignore($download->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
            'document_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg', 'max:10240'],
        ]);

        $payload = [
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'is_published' => $validated['is_published'],
        ];

        if ($request->hasFile('document_file')) {
            Storage::disk('public')->delete($download->file_public_path);
            $file = $request->file('document_file');
            $payload['file_public_path'] = $file->store('downloads', 'public');
            $payload['original_filename'] = $file->getClientOriginalName();
            $payload['file_size_bytes'] = (int) $file->getSize();
            $payload['mime_type'] = $file->getMimeType() ?: 'application/pdf';
        }

        $download->update($payload);

        return back()->with('success', 'Berkas unduhan publik berhasil diperbarui.');
    }

    public function destroy(CmsDownload $download): RedirectResponse
    {
        Gate::authorize('manage-cms');

        Storage::disk('public')->delete($download->file_public_path);
        $download->delete();

        return back()->with('success', 'Berkas unduhan berhasil dihapus.');
    }
}

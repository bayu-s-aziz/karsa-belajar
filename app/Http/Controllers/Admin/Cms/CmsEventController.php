<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\CmsEvent;
use App\Services\HtmlSanitizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CmsEventController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-cms');

        $events = CmsEvent::query()
            ->with('creator:id,name')
            ->orderByDesc('starts_at')
            ->paginate(15)
            ->through(static fn (CmsEvent $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'description_html' => $event->description_html,
                'location' => $event->location,
                'learning_mode' => $event->learning_mode,
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
                'status' => $event->status,
                'creator_name' => $event->creator?->name ?? '-',
            ]);

        return Inertia::render('admin/Cms/Events', [
            'events' => $events,
        ]);
    }

    public function store(Request $request, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'unique:cms_events,slug'],
            'description_html' => ['required', 'string'],
            'location' => ['required', 'string', 'max:180'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,umum'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['required', 'string', 'in:draft,terbit'],
        ]);

        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['title']).'-'.Str::lower(Str::random(4));
        $validated['description_html'] = $sanitizer->sanitize($validated['description_html']);
        $validated['created_by'] = $request->user()->id;

        CmsEvent::query()->create($validated);

        return back()->with('success', 'Agenda kegiatan berhasil ditambahkan.');
    }

    public function update(Request $request, CmsEvent $event, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:220', Rule::unique('cms_events', 'slug')->ignore($event->id)],
            'description_html' => ['required', 'string'],
            'location' => ['required', 'string', 'max:180'],
            'learning_mode' => ['required', 'string', 'in:tatap_muka,tutorial,mandiri,umum'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['required', 'string', 'in:draft,terbit'],
        ]);

        $validated['description_html'] = $sanitizer->sanitize($validated['description_html']);
        $event->update($validated);

        return back()->with('success', 'Agenda kegiatan berhasil diperbarui.');
    }

    public function destroy(CmsEvent $event): RedirectResponse
    {
        Gate::authorize('manage-cms');
        $event->delete();

        return back()->with('success', 'Agenda kegiatan berhasil dihapus.');
    }
}

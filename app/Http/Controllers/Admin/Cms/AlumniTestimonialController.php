<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\AlumniTestimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AlumniTestimonialController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-cms');

        $testimonials = AlumniTestimonial::query()
            ->with('curator:id,name')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (AlumniTestimonial $item): array => [
                'id' => $item->id,
                'alumni_name' => $item->alumni_name,
                'program_label' => $item->program_label,
                'current_occupation_or_campus' => $item->current_occupation_or_campus,
                'quote_text' => $item->quote_text,
                'is_published' => $item->is_published,
                'sort_order' => $item->sort_order,
                'curator_name' => $item->curator?->name,
            ]);

        return Inertia::render('admin/Cms/Testimonials', [
            'testimonials' => $testimonials,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'alumni_name' => ['required', 'string', 'max:150'],
            'program_label' => ['required', 'string', 'max:120'],
            'current_occupation_or_campus' => ['required', 'string', 'max:160'],
            'quote_text' => ['required', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $validated['curated_by'] = $request->user()->id;

        AlumniTestimonial::query()->create($validated);

        return back()->with('success', 'Testimoni alumni berhasil ditambahkan.');
    }

    public function update(Request $request, AlumniTestimonial $testimonial): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'alumni_name' => ['required', 'string', 'max:150'],
            'program_label' => ['required', 'string', 'max:120'],
            'current_occupation_or_campus' => ['required', 'string', 'max:160'],
            'quote_text' => ['required', 'string', 'max:1000'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $validated['curated_by'] = $request->user()->id;
        $testimonial->update($validated);

        return back()->with('success', 'Testimoni alumni berhasil diperbarui.');
    }

    public function destroy(AlumniTestimonial $testimonial): RedirectResponse
    {
        Gate::authorize('manage-cms');
        $testimonial->delete();

        return back()->with('success', 'Testimoni alumni berhasil dihapus.');
    }
}

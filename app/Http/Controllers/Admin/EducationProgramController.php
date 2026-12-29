<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducationProgram;
use App\Services\HtmlSanitizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EducationProgramController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', EducationProgram::class);

        $programs = EducationProgram::query()
            ->withCount([
                'students as active_students_count' => fn ($q) => $q->where('status', 'aktif'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'id' => $program->id,
                'code' => $program->code,
                'slug' => $program->slug,
                'name' => $program->name,
                'equivalency_label' => $program->equivalency_label,
                'category' => $program->category,
                'target_age_description' => $program->target_age_description,
                'learning_modes_json' => $program->learning_modes_json ?? [],
                'duration_description' => $program->duration_description,
                'total_skk_target' => $program->total_skk_target,
                'requirements_json' => $program->requirements_json ?? [],
                'curriculum_highlights_json' => $program->curriculum_highlights_json ?? [],
                'summary' => $program->summary,
                'body_html' => $program->body_html,
                'is_active' => $program->is_active,
                'is_accepting_ppdb' => $program->is_accepting_ppdb,
                'sort_order' => $program->sort_order,
                'meta_title' => $program->meta_title ?? '',
                'meta_description' => $program->meta_description ?? '',
                'active_students_count' => (int) $program->active_students_count,
                'cover_url' => $program->cover_public_path ? Storage::disk('public')->url($program->cover_public_path) : null,
            ]);

        return Inertia::render('admin/Programs/Index', [
            'programs' => $programs,
        ]);
    }

    public function store(Request $request, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('create', EducationProgram::class);

        $validated = $this->validateProgram($request);
        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['name']);
        $validated['body_html'] = $sanitizer->sanitize($validated['body_html']);

        if ($request->hasFile('cover_file')) {
            $validated['cover_public_path'] = $request->file('cover_file')->store('programs', 'public');
        }
        unset($validated['cover_file']);

        EducationProgram::query()->create($validated);

        return back()->with('success', 'Program pendidikan baru berhasil ditambahkan.');
    }

    public function update(Request $request, EducationProgram $program, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('update', $program);

        $validated = $this->validateProgram($request, $program->id);
        $validated['slug'] = ($validated['slug'] ?? null) ?: Str::slug($validated['name']);
        $validated['body_html'] = $sanitizer->sanitize($validated['body_html']);

        if ($request->hasFile('cover_file')) {
            if ($program->cover_public_path) {
                Storage::disk('public')->delete($program->cover_public_path);
            }
            $validated['cover_public_path'] = $request->file('cover_file')->store('programs', 'public');
        }
        unset($validated['cover_file']);

        $program->update($validated);

        return back()->with('success', "Program {$program->name} berhasil diperbarui.");
    }

    public function destroy(EducationProgram $program): RedirectResponse
    {
        Gate::authorize('delete', $program);

        if ($program->students()->exists() || $program->levels()->exists()) {
            return back()->with('error', 'Program tidak dapat dihapus karena masih memiliki data tingkatan atau Warga Belajar terkait.');
        }

        if ($program->cover_public_path) {
            Storage::disk('public')->delete($program->cover_public_path);
        }

        $program->delete();

        return back()->with('success', 'Program pendidikan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProgram(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('education_programs', 'code')->ignore($ignoreId)],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('education_programs', 'slug')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:150'],
            'equivalency_label' => ['required', 'string', 'max:80'],
            'category' => ['required', 'string', 'in:kesetaraan,keaksaraan,kursus_keterampilan'],
            'target_age_description' => ['required', 'string', 'max:160'],
            'learning_modes_json' => ['required', 'array', 'min:1'],
            'learning_modes_json.*' => ['string', 'in:tatap_muka,tutorial,mandiri'],
            'duration_description' => ['required', 'string', 'max:120'],
            'total_skk_target' => ['required', 'integer', 'min:0', 'max:300'],
            'requirements_json' => ['required', 'array', 'min:1'],
            'requirements_json.*' => ['string', 'max:255'],
            'curriculum_highlights_json' => ['nullable', 'array'],
            'curriculum_highlights_json.*' => ['string', 'max:255'],
            'summary' => ['required', 'string', 'max:500'],
            'body_html' => ['required', 'string'],
            'is_active' => ['required', 'boolean'],
            'is_accepting_ppdb' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'cover_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);
    }
}

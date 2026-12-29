<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\EducationProgram;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProgramPageController extends Controller
{
    public function index(): Response
    {
        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->withCount([
                'students as active_students_count' => fn ($query) => $query->where('status', 'aktif'),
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
                'learning_modes' => $program->learning_modes_json ?? [],
                'duration_description' => $program->duration_description,
                'total_skk_target' => $program->total_skk_target,
                'summary' => $program->summary,
                'is_accepting_ppdb' => $program->is_accepting_ppdb,
                'active_students_count' => (int) $program->active_students_count,
                'cover_url' => $program->cover_public_path ? Storage::disk('public')->url($program->cover_public_path) : null,
            ]);

        return Inertia::render('public/Programs/Index', [
            'programs' => $programs,
        ]);
    }

    public function show(EducationProgram $program): Response
    {
        if (! $program->is_active) {
            abort(404);
        }

        $program->load(['levels' => fn ($query) => $query->orderBy('id')]);

        $otherPrograms = EducationProgram::query()
            ->where('is_active', true)
            ->where('id', '!=', $program->id)
            ->orderBy('sort_order')
            ->get(['id', 'slug', 'name', 'equivalency_label', 'category']);

        return Inertia::render('public/Programs/Show', [
            'program' => [
                'id' => $program->id,
                'code' => $program->code,
                'slug' => $program->slug,
                'name' => $program->name,
                'equivalency_label' => $program->equivalency_label,
                'category' => $program->category,
                'target_age_description' => $program->target_age_description,
                'learning_modes' => $program->learning_modes_json ?? [],
                'duration_description' => $program->duration_description,
                'total_skk_target' => $program->total_skk_target,
                'requirements' => $program->requirements_json ?? [],
                'curriculum_highlights' => $program->curriculum_highlights_json ?? [],
                'summary' => $program->summary,
                'body_html' => $program->body_html,
                'is_accepting_ppdb' => $program->is_accepting_ppdb,
                'meta_title' => $program->meta_title ?: $program->name,
                'meta_description' => $program->meta_description ?: $program->summary,
                'cover_url' => $program->cover_public_path ? Storage::disk('public')->url($program->cover_public_path) : null,
                'levels' => $program->levels->map(static fn ($level): array => [
                    'id' => $level->id,
                    'code' => $level->code,
                    'name' => $level->name,
                    'phase_code' => $level->phase_code,
                    'grade_equivalent' => $level->grade_equivalent,
                    'min_skk_required' => $level->min_skk_required,
                ])->all(),
            ],
            'otherPrograms' => $otherPrograms,
        ]);
    }
}

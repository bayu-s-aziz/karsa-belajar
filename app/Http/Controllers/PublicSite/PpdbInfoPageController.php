<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsDownload;
use App\Models\EducationProgram;
use App\Models\InstitutionProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PpdbInfoPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $profile = InstitutionProfile::query()->first();
        $selectedProgramSlug = trim((string) $request->string('program', ''));

        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'id' => $program->id,
                'code' => $program->code,
                'slug' => $program->slug,
                'name' => $program->name,
                'equivalency_label' => $program->equivalency_label,
                'target_age_description' => $program->target_age_description,
                'learning_modes' => $program->learning_modes_json ?? [],
                'duration_description' => $program->duration_description,
                'total_skk_target' => $program->total_skk_target,
                'requirements' => $program->requirements_json ?? [],
                'is_accepting_ppdb' => $program->is_accepting_ppdb,
            ]);

        $brochure = CmsDownload::query()
            ->where('is_published', true)
            ->where('slug', 'like', '%ppdb%')
            ->first();

        return Inertia::render('public/Ppdb/Info', [
            'ppdb' => $profile ? [
                'is_open' => $profile->ppdb_is_open,
                'active_wave_label' => $profile->ppdb_active_wave_label,
                'period_label' => $profile->ppdb_period_label,
                'information_html' => $profile->ppdb_information_html,
                'whatsapp_number' => $profile->whatsapp_number,
                'phone' => $profile->phone,
                'service_hours' => $profile->service_hours,
                'address' => $profile->address,
                'city' => $profile->city,
            ] : null,
            'programs' => $programs,
            'selectedProgramSlug' => $selectedProgramSlug,
            'brochureUrl' => $brochure ? route('public.downloads.file', ['download' => $brochure->slug]) : null,
        ]);
    }
}

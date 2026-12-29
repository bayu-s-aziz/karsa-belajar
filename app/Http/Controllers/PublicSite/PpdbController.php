<?php

namespace App\Http\Controllers\PublicSite;

use App\Actions\Ppdb\SubmitPpdbApplicationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\StorePpdbApplicationRequest;
use App\Models\CmsDownload;
use App\Models\EducationProgram;
use App\Models\InstitutionProfile;
use App\Models\PpdbWave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Honeypot\Honeypot;

class PpdbController extends Controller
{
    public function create(Request $request, Honeypot $honeypot): Response
    {
        $profile = InstitutionProfile::query()->first();
        $selectedProgramSlug = trim((string) $request->string('program', ''));

        $activeWaves = PpdbWave::query()
            ->with('academicYear:id,name')
            ->where('is_active', true)
            ->orderBy('registration_start')
            ->get()
            ->map(static fn (PpdbWave $wave): array => [
                'id' => $wave->id,
                'code' => $wave->code,
                'name' => $wave->name,
                'academic_year_name' => $wave->academicYear?->name ?? '-',
                'registration_start' => $wave->registration_start->toDateString(),
                'registration_end' => $wave->registration_end->toDateString(),
                'quota' => $wave->quota,
                'registration_fee' => (string) $wave->registration_fee,
                'description' => $wave->description,
            ]);

        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->with(['levels' => fn ($q) => $q->orderBy('id')])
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
                'levels' => $program->levels->map(static fn ($lvl): array => [
                    'id' => $lvl->id,
                    'code' => $lvl->code,
                    'name' => $lvl->name,
                    'phase_code' => $lvl->phase_code,
                ])->all(),
            ]);

        $brochure = CmsDownload::query()
            ->where('is_published', true)
            ->where('slug', 'like', '%ppdb%')
            ->first();

        return Inertia::render('public/Ppdb/Register', [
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
            'activeWaves' => $activeWaves,
            'programs' => $programs,
            'selectedProgramSlug' => $selectedProgramSlug,
            'brochureUrl' => $brochure ? route('public.downloads.file', ['download' => $brochure->slug]) : null,
            'honeypot' => $honeypot->toArray(),
        ]);
    }

    public function store(
        StorePpdbApplicationRequest $request,
        SubmitPpdbApplicationAction $action,
    ): RedirectResponse {
        $files = [];
        foreach (array_keys(SubmitPpdbApplicationAction::UPLOAD_FIELD_TO_CATEGORY) as $field) {
            $files[$field] = $request->file($field);
        }

        $application = $action->execute(
            $request->validated(),
            $files,
            'online',
            null,
            $request->ip(),
        );

        $verified = $request->session()->get('verified_ppdb_registrations', []);
        $verified[] = $application->registration_number;
        $request->session()->put('verified_ppdb_registrations', array_values(array_unique($verified)));

        return redirect()
            ->route('public.ppdb.status.index', ['nomor' => $application->registration_number])
            ->with('success', "Pendaftaran PPDB berhasil dikirim! Nomor Registrasi Anda adalah {$application->registration_number}.");
    }
}

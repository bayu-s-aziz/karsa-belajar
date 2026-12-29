<?php

namespace App\Services;

use App\Models\EducationProgram;
use App\Models\InstitutionProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PublicSiteCacheService
{
    private const CACHE_KEY = 'karsa_belajar.public_site_shared_v1';

    /**
     * @return array<string, mixed>
     */
    public function getSharedSiteData(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(30), function (): array {
            $profile = InstitutionProfile::query()->first();
            $programs = EducationProgram::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'code', 'slug', 'name', 'equivalency_label', 'category', 'is_accepting_ppdb']);

            return [
                'institution' => $profile ? [
                    'name' => $profile->name,
                    'short_name' => $profile->short_name,
                    'tagline' => $profile->tagline,
                    'npsn' => $profile->npsn,
                    'accreditation_grade' => $profile->accreditation_grade,
                    'accreditation_valid_until' => $profile->accreditation_valid_until?->toDateString(),
                    'address' => $profile->address,
                    'city' => $profile->city,
                    'province' => $profile->province,
                    'phone' => $profile->phone,
                    'whatsapp_number' => $profile->whatsapp_number,
                    'email' => $profile->email,
                    'service_hours' => $profile->service_hours,
                    'social_links' => $profile->social_links_json ?? [],
                    'logo_url' => $profile->logo_public_path ? Storage::disk('public')->url($profile->logo_public_path) : null,
                    'ppdb_is_open' => $profile->ppdb_is_open,
                    'ppdb_active_wave_label' => $profile->ppdb_active_wave_label,
                    'ppdb_period_label' => $profile->ppdb_period_label,
                    'seo_default_title' => $profile->seo_default_title,
                    'seo_default_description' => $profile->seo_default_description,
                ] : null,
                'navPrograms' => $programs->map(static fn (EducationProgram $program): array => [
                    'id' => $program->id,
                    'code' => $program->code,
                    'slug' => $program->slug,
                    'name' => $program->name,
                    'equivalency_label' => $program->equivalency_label,
                    'category' => $program->category,
                    'is_accepting_ppdb' => $program->is_accepting_ppdb,
                ])->all(),
            ];
        });
    }

    public function clear(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

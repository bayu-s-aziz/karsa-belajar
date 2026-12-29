<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\InstitutionProfile;
use App\Models\TbmCollection;
use App\Models\Tutor;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionProfilePageController extends Controller
{
    public function __invoke(): Response
    {
        $profile = InstitutionProfile::query()->firstOrFail();

        $publicTutors = Tutor::query()
            ->where('is_active', true)
            ->where('show_on_public_web', true)
            ->orderBy('full_name')
            ->get()
            ->map(static fn (Tutor $tutor): array => [
                'id' => $tutor->id,
                'display_name' => $tutor->displayName(),
                'specialization' => $tutor->specialization,
                'highest_education' => $tutor->highest_education,
                'major' => $tutor->major,
                'is_certified' => $tutor->is_certified,
                'public_bio' => $tutor->public_bio,
                'photo_url' => $tutor->photo_public_path ? Storage::disk('public')->url($tutor->photo_public_path) : null,
            ]);

        $facilities = Facility::query()
            ->where('is_public_featured', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(static fn (Facility $facility): array => [
                'id' => $facility->id,
                'code' => $facility->code,
                'name' => $facility->name,
                'category' => $facility->category,
                'capacity' => $facility->capacity,
                'quantity' => $facility->quantity,
                'condition' => $facility->condition,
                'description' => $facility->description,
                'photo_url' => $facility->photo_public_path ? Storage::disk('public')->url($facility->photo_public_path) : null,
            ]);

        $tbmCollections = TbmCollection::query()
            ->where('is_featured_public', true)
            ->orderBy('title')
            ->limit(8)
            ->get(['id', 'code', 'title', 'author', 'category', 'publication_year', 'stock_available', 'stock_total']);

        return Inertia::render('public/Profile', [
            'profile' => [
                'name' => $profile->name,
                'short_name' => $profile->short_name,
                'tagline' => $profile->tagline,
                'npsn' => $profile->npsn,
                'sk_pendirian_number' => $profile->sk_pendirian_number,
                'sk_pendirian_date' => $profile->sk_pendirian_date?->toDateString(),
                'operational_permit_number' => $profile->operational_permit_number,
                'operational_permit_valid_until' => $profile->operational_permit_valid_until?->toDateString(),
                'accreditation_grade' => $profile->accreditation_grade,
                'accreditation_sk_number' => $profile->accreditation_sk_number,
                'accreditation_valid_until' => $profile->accreditation_valid_until?->toDateString(),
                'headmaster_name' => $profile->headmaster_name,
                'treasurer_name' => $profile->treasurer_name,
                'operator_name' => $profile->operator_name,
                'history_html' => $profile->history_html,
                'vision_text' => $profile->vision_text,
                'missions' => $profile->missions_json ?? [],
                'address' => $profile->address,
                'village' => $profile->village,
                'district' => $profile->district,
                'city' => $profile->city,
                'province' => $profile->province,
                'postal_code' => $profile->postal_code,
            ],
            'tutors' => $publicTutors,
            'facilities' => $facilities,
            'tbmCollections' => $tbmCollections,
            'tbmTotalTitles' => TbmCollection::query()->count(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInstitutionProfileRequest;
use App\Models\InstitutionProfile;
use App\Services\HtmlSanitizerService;
use App\Services\LetterheadSpecimenPdfService;
use App\Services\PrivateDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionProfileController extends Controller
{
    public function edit(Request $request, PrivateDocumentService $privateDocuments): Response
    {
        $profile = InstitutionProfile::query()
            ->with(['headmasterSignature', 'institutionStamp'])
            ->firstOrFail();

        Gate::authorize('view', $profile);

        $canManageOfficialSeals = $request->user()->can('private_documents.manage_official');

        return Inertia::render('admin/Institution/Edit', [
            'canEdit' => $request->user()->can('institution.manage'),
            'canManageOfficialSeals' => $canManageOfficialSeals,
            'profile' => [
                'id' => $profile->id,
                'name' => $profile->name,
                'short_name' => $profile->short_name,
                'tagline' => $profile->tagline ?? '',
                'npsn' => $profile->npsn,
                'sk_pendirian_number' => $profile->sk_pendirian_number ?? '',
                'sk_pendirian_date' => $profile->sk_pendirian_date?->toDateString() ?? '',
                'operational_permit_number' => $profile->operational_permit_number ?? '',
                'operational_permit_valid_until' => $profile->operational_permit_valid_until?->toDateString() ?? '',
                'accreditation_grade' => $profile->accreditation_grade,
                'accreditation_sk_number' => $profile->accreditation_sk_number ?? '',
                'accreditation_valid_until' => $profile->accreditation_valid_until?->toDateString() ?? '',
                'headmaster_name' => $profile->headmaster_name,
                'headmaster_nip_nuptk' => $profile->headmaster_nip_nuptk ?? '',
                'treasurer_name' => $profile->treasurer_name ?? '',
                'operator_name' => $profile->operator_name ?? '',
                'history_html' => $profile->history_html ?? '',
                'vision_text' => $profile->vision_text ?? '',
                'missions_json' => $profile->missions_json ?? [],
                'address' => $profile->address,
                'village' => $profile->village ?? '',
                'district' => $profile->district ?? '',
                'city' => $profile->city,
                'province' => $profile->province,
                'postal_code' => $profile->postal_code ?? '',
                'latitude' => $profile->latitude !== null ? (string) $profile->latitude : '',
                'longitude' => $profile->longitude !== null ? (string) $profile->longitude : '',
                'map_embed_url' => $profile->map_embed_url ?? '',
                'phone' => $profile->phone,
                'whatsapp_number' => $profile->whatsapp_number,
                'email' => $profile->email,
                'service_hours' => $profile->service_hours,
                'social_links_json' => $profile->social_links_json ?? [],
                'letterhead_institution_parent' => $profile->letterhead_institution_parent ?? '',
                'letterhead_subtitle' => $profile->letterhead_subtitle ?? '',
                'letterhead_footer_text' => $profile->letterhead_footer_text ?? '',
                'logo_url' => $profile->logo_public_path ? Storage::disk('public')->url($profile->logo_public_path) : null,
                'hero_title' => $profile->hero_title,
                'hero_subtitle' => $profile->hero_subtitle,
                'hero_banner_url' => $profile->hero_banner_public_path ? Storage::disk('public')->url($profile->hero_banner_public_path) : null,
                'headmaster_signature_signed_url' => $canManageOfficialSeals
                    ? $privateDocuments->temporarySignedUrl($profile->headmasterSignature)
                    : null,
                'institution_stamp_signed_url' => $canManageOfficialSeals
                    ? $privateDocuments->temporarySignedUrl($profile->institutionStamp)
                    : null,
                'ppdb_is_open' => $profile->ppdb_is_open,
                'ppdb_active_wave_label' => $profile->ppdb_active_wave_label,
                'ppdb_period_label' => $profile->ppdb_period_label ?? '',
                'ppdb_information_html' => $profile->ppdb_information_html ?? '',
                'seo_default_title' => $profile->seo_default_title,
                'seo_default_description' => $profile->seo_default_description,
            ],
        ]);
    }

    public function update(
        UpdateInstitutionProfileRequest $request,
        HtmlSanitizerService $sanitizer,
        PrivateDocumentService $privateDocuments,
    ): RedirectResponse {
        $profile = InstitutionProfile::query()
            ->with(['headmasterSignature', 'institutionStamp'])
            ->firstOrFail();

        Gate::authorize('update', $profile);

        $validated = $request->safe()->except([
            'logo_file',
            'hero_banner_file',
            'headmaster_signature_file',
            'institution_stamp_file',
        ]);

        $validated['history_html'] = $sanitizer->sanitize($validated['history_html'] ?? '');
        $validated['ppdb_information_html'] = $sanitizer->sanitize($validated['ppdb_information_html'] ?? '');
        $validated['missions_json'] = array_values(array_filter(
            array_map(static fn (string $item): string => trim($item), $validated['missions_json'] ?? []),
            static fn (string $item): bool => $item !== '',
        ));

        if ($request->hasFile('logo_file')) {
            if ($profile->logo_public_path) {
                Storage::disk('public')->delete($profile->logo_public_path);
            }
            $validated['logo_public_path'] = $request->file('logo_file')->store('institution', 'public');
        }

        if ($request->hasFile('hero_banner_file')) {
            if ($profile->hero_banner_public_path) {
                Storage::disk('public')->delete($profile->hero_banner_public_path);
            }
            $validated['hero_banner_public_path'] = $request->file('hero_banner_file')->store('institution', 'public');
        }

        if ($request->hasFile('headmaster_signature_file')) {
            Gate::authorize('manageOfficialSeals', $profile);
            $oldSignature = $profile->headmasterSignature;
            $newDoc = $privateDocuments->storeUploadedFile(
                $request->file('headmaster_signature_file'),
                'ttd_pejabat',
                $profile,
                $request->user(),
            );
            $validated['headmaster_signature_document_id'] = $newDoc->id;
            $profile->update($validated);
            $privateDocuments->deleteDocument($oldSignature);
            $validated = [];
        }

        if ($request->hasFile('institution_stamp_file')) {
            Gate::authorize('manageOfficialSeals', $profile);
            $oldStamp = $profile->institutionStamp;
            $newDoc = $privateDocuments->storeUploadedFile(
                $request->file('institution_stamp_file'),
                'stempel_lembaga',
                $profile,
                $request->user(),
            );
            $validated['institution_stamp_document_id'] = $newDoc->id;
            $profile->update($validated);
            $privateDocuments->deleteDocument($oldStamp);
            $validated = [];
        }

        if ($validated !== []) {
            $profile->update($validated);
        }

        return back()->with('success', 'Profil lembaga, legalitas, dan konfigurasi situs publik berhasil diperbarui.');
    }

    public function specimenPdf(LetterheadSpecimenPdfService $pdfService): HttpResponse
    {
        $profile = InstitutionProfile::query()->firstOrFail();
        Gate::authorize('view', $profile);

        return $pdfService->renderSpecimen($profile);
    }
}

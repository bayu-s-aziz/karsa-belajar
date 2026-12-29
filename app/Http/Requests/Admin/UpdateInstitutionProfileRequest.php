<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInstitutionProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('institution.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'short_name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:220'],
            'npsn' => ['required', 'string', 'size:8'],
            'sk_pendirian_number' => ['nullable', 'string', 'max:120'],
            'sk_pendirian_date' => ['nullable', 'date'],
            'operational_permit_number' => ['nullable', 'string', 'max:120'],
            'operational_permit_valid_until' => ['nullable', 'date'],
            'accreditation_grade' => ['required', 'string', 'in:A,B,C,Belum Terakreditasi'],
            'accreditation_sk_number' => ['nullable', 'string', 'max:120'],
            'accreditation_valid_until' => ['nullable', 'date'],
            'headmaster_name' => ['required', 'string', 'max:150'],
            'headmaster_nip_nuptk' => ['nullable', 'string', 'max:40'],
            'treasurer_name' => ['nullable', 'string', 'max:150'],
            'operator_name' => ['nullable', 'string', 'max:150'],
            'history_html' => ['nullable', 'string'],
            'vision_text' => ['nullable', 'string', 'max:1500'],
            'missions_json' => ['nullable', 'array'],
            'missions_json.*' => ['string', 'max:300'],
            'address' => ['required', 'string', 'max:500'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'map_embed_url' => ['nullable', 'url', 'max:1000'],
            'phone' => ['required', 'string', 'max:40'],
            'whatsapp_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'service_hours' => ['required', 'string', 'max:180'],
            'social_links_json' => ['nullable', 'array'],
            'letterhead_institution_parent' => ['nullable', 'string', 'max:180'],
            'letterhead_subtitle' => ['nullable', 'string', 'max:180'],
            'letterhead_footer_text' => ['nullable', 'string', 'max:255'],
            'hero_title' => ['required', 'string', 'max:200'],
            'hero_subtitle' => ['required', 'string', 'max:1000'],
            'ppdb_is_open' => ['required', 'boolean'],
            'ppdb_active_wave_label' => ['required', 'string', 'max:120'],
            'ppdb_period_label' => ['nullable', 'string', 'max:120'],
            'ppdb_information_html' => ['nullable', 'string'],
            'seo_default_title' => ['required', 'string', 'max:160'],
            'seo_default_description' => ['required', 'string', 'max:320'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'hero_banner_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'headmaster_signature_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'institution_stamp_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }
}

<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\StorePublicInquiryRequest;
use App\Models\InstitutionProfile;
use App\Models\PublicInquiry;
use App\Services\SequenceGeneratorService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Honeypot\Honeypot;

class ContactPageController extends Controller
{
    public function index(Honeypot $honeypot): Response
    {
        $profile = InstitutionProfile::query()->first();

        return Inertia::render('public/Contact/Index', [
            'contact' => $profile ? [
                'name' => $profile->name,
                'address' => $profile->address,
                'village' => $profile->village,
                'district' => $profile->district,
                'city' => $profile->city,
                'province' => $profile->province,
                'postal_code' => $profile->postal_code,
                'phone' => $profile->phone,
                'whatsapp_number' => $profile->whatsapp_number,
                'email' => $profile->email,
                'service_hours' => $profile->service_hours,
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'map_embed_url' => $profile->map_embed_url,
                'social_links' => $profile->social_links_json ?? [],
            ] : null,
            'honeypot' => $honeypot->toArray(),
        ]);
    }

    public function store(StorePublicInquiryRequest $request, SequenceGeneratorService $sequence): RedirectResponse
    {
        $ticketCode = $sequence->nextCode('PSN', now()->format('Y'));

        PublicInquiry::query()->create([
            'ticket_code' => $ticketCode,
            'sender_name' => $request->string('sender_name')->trim()->toString(),
            'sender_phone' => $request->string('sender_phone')->trim()->toString(),
            'sender_email' => $request->filled('sender_email') ? $request->string('sender_email')->trim()->toString() : null,
            'subject' => $request->string('subject')->trim()->toString(),
            'message' => $request->string('message')->trim()->toString(),
            'status' => 'baru',
            'ip_address' => $request->ip(),
        ]);

        return back()
            ->with('success', "Pesan Anda berhasil dikirim dengan nomor tiket {$ticketCode}. Tim layanan PKBM akan menindaklanjuti pada jam layanan.")
            ->with('ticketCode', $ticketCode);
    }
}

<?php

use App\Models\InstitutionProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('melindungi dokumen privat dari akses tanpa signature, signature kedaluwarsa, dan akses lintas role (anti-IDOR)', function (): void {
    $profile = InstitutionProfile::query()->with('headmasterSignature')->firstOrFail();
    $signatureDoc = $profile->headmasterSignature;
    expect($signatureDoc)->not->toBeNull();

    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $wb = User::query()->where('username', '202603001')->firstOrFail();

    // 1. Akses tanpa signature URL -> 403
    $this->actingAs($ketua)
        ->get("/dokumen-privat/{$signatureDoc->uuid}")
        ->assertForbidden();

    // 2. Akses dengan signature kedaluwarsa -> 403
    $expiredUrl = URL::temporarySignedRoute(
        'private-documents.show',
        now()->subMinute(),
        ['privateDocument' => $signatureDoc->uuid],
    );
    $this->actingAs($ketua)->get($expiredUrl)->assertForbidden();

    // 3. Signed URL aktif namun diakses oleh Warga Belajar -> 403 (Policy anti-IDOR)
    $validSignedUrl = URL::temporarySignedRoute(
        'private-documents.show',
        now()->addMinutes(10),
        ['privateDocument' => $signatureDoc->uuid],
    );
    $this->actingAs($wb)->get($validSignedUrl)->assertForbidden();

    // 4. Signed URL aktif diakses oleh Ketua PKBM -> 200 dengan header no-store
    $response = $this->actingAs($ketua)->get($validSignedUrl);
    $response->assertOk();
    expect($response->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('no-store');
});

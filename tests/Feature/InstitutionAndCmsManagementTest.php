<?php

use App\Models\CmsCategory;
use App\Models\CmsPost;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\InstitutionProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('memperbarui profil lembaga, menyimpan tanda tangan ke disk privat, mencatat audit log, dan merender PDF kop resmi', function (): void {
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
    $profile = InstitutionProfile::query()->firstOrFail();

    $fakeSig = UploadedFile::fake()->image('ttd-baru.png', 200, 80);

    $this->actingAs($ketua)
        ->post('/admin/profil-lembaga', [
            'name' => 'PKBM Karsa Belajar Nusantara Bandung',
            'short_name' => $profile->short_name,
            'tagline' => $profile->tagline,
            'npsn' => $profile->npsn,
            'accreditation_grade' => 'A',
            'headmaster_name' => $profile->headmaster_name,
            'address' => $profile->address,
            'city' => $profile->city,
            'province' => $profile->province,
            'phone' => $profile->phone,
            'whatsapp_number' => $profile->whatsapp_number,
            'email' => $profile->email,
            'service_hours' => $profile->service_hours,
            'hero_title' => $profile->hero_title,
            'hero_subtitle' => $profile->hero_subtitle,
            'ppdb_is_open' => true,
            'ppdb_active_wave_label' => $profile->ppdb_active_wave_label,
            'seo_default_title' => $profile->seo_default_title,
            'seo_default_description' => $profile->seo_default_description,
            'headmaster_signature_file' => $fakeSig,
        ])
        ->assertRedirect();

    $freshProfile = $profile->fresh()->load('headmasterSignature');
    expect($freshProfile->name)->toBe('PKBM Karsa Belajar Nusantara Bandung')
        ->and($freshProfile->headmasterSignature)->not->toBeNull()
        ->and($freshProfile->headmasterSignature->disk)->toBe('local')
        ->and(Storage::disk('local')->exists($freshProfile->headmasterSignature->storage_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($freshProfile->headmasterSignature->storage_path))->toBeFalse();

    // Audit log mencatat pembaruan profil lembaga
    $auditExists = Activity::query()
        ->where('log_name', 'profil_lembaga')
        ->where('causer_id', $ketua->id)
        ->exists();
    expect($auditExists)->toBeTrue();

    // Cetak PDF Kop Resmi berhasil dan menghasilkan dokumen PDF valid
    $pdfResponse = $this->actingAs($ketua)->get('/admin/profil-lembaga/contoh-kop-pdf');
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('Content-Type'))->toContain('application/pdf');
});

it('mensanitasi skrip berbahaya XSS saat admin CMS menerbitkan artikel baru', function (): void {
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $category = CmsCategory::query()->where('type', 'berita')->firstOrFail();

    $dirtyHtml = '<h2>Pengumuman Aman</h2><script>alert("xss")</script><p onclick="steal()">Halo Warga Belajar</p><a href="javascript:alert(1)">Tautan Jahat</a>';

    $this->actingAs($adminCms)
        ->post('/admin/cms/artikel', [
            'category_id' => $category->id,
            'title' => 'Uji Sanitasi Artikel CMS',
            'type' => 'berita',
            'excerpt' => 'Ringkasan artikel uji sanitasi XSS.',
            'content_html' => $dirtyHtml,
            'status' => 'terbit',
            'is_pinned' => false,
        ])
        ->assertRedirect();

    $saved = CmsPost::query()->where('title', 'Uji Sanitasi Artikel CMS')->firstOrFail();
    expect($saved->content_html)
        ->toContain('Halo Warga Belajar')
        ->not->toContain('<script>')
        ->not->toContain('onclick=')
        ->not->toContain('javascript:');
});

it('menolak pengajuan pemakaian ruang yang bentrok dengan jadwal ruang yang telah disetujui', function (): void {
    $tutor = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $tu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $room = Facility::query()->where('code', 'RBL-01')->firstOrFail();

    $start = now()->addDays(10)->setTime(9, 0)->format('Y-m-d H:i:s');
    $end = now()->addDays(10)->setTime(11, 0)->format('Y-m-d H:i:s');

    // Jadwal pertama disetujui
    FacilityBooking::query()->create([
        'facility_id' => $room->id,
        'booked_by' => $tu->id,
        'approved_by' => $tu->id,
        'purpose' => 'Kelas Tatap Muka Paket B',
        'starts_at' => $start,
        'ends_at' => $end,
        'status' => 'disetujui',
    ]);

    // Tutor mencoba mengajukan jadwal beririsan (10:00 - 12:00) pada ruang yang sama -> wajib gagal validasi
    $this->actingAs($tutor)
        ->post('/tutor/peminjaman-ruang', [
            'facility_id' => $room->id,
            'purpose' => 'Tutorial Bentrok',
            'starts_at' => now()->addDays(10)->setTime(10, 0)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(10)->setTime(12, 0)->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('starts_at');
});

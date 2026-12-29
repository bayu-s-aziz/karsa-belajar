<?php

use App\Models\CmsDownload;
use App\Models\CmsPost;
use App\Models\DocumentVerification;
use App\Models\PublicInquiry;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    config()->set('honeypot.enabled', false);
});

it('merender seluruh halaman website publik dengan data nyata dari MySQL tanpa bocor data sensitif', function (): void {
    $this->get('/')->assertOk()->assertSee('PKBM Karsa Belajar Nusantara');

    // Profil harus menampilkan tutor publik dan menyembunyikan tutor internal + kolom sensitif NIK/honor
    $profileResponse = $this->get('/profil')->assertOk();
    $profileResponse->assertSee('Budi Santoso, S.Pd.');
    $profileResponse->assertDontSee('Fauzan Ramadhan');
    $profileResponse->assertDontSee('3273021405890001');
    $profileResponse->assertDontSee('honorarium_rate_per_hour');

    $this->get('/program')->assertOk()->assertSee('Pendidikan Kesetaraan Paket C');
    $this->get('/program/paket-c-setara-sma')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Programs/Show')
            ->where('program.code', 'PAKET_C')
            ->where('program.levels.0.name', 'Tingkatan 5 / Fase E (Setara Kelas X)'));

    // Berita publik hanya menampilkan artikel terbit, artikel draft harus 404 dan tidak muncul di index
    $postsResponse = $this->get('/berita')->assertOk();
    $postsResponse->assertSee('Penerimaan Warga Belajar Baru Gelombang 1');
    $postsResponse->assertDontSee('Rancangan Internal Evaluasi Tengah Semester');

    $this->get('/berita/penerimaan-warga-belajar-baru-2026-2027')->assertOk();
    $this->get('/berita/rancangan-internal-evaluasi-draft')->assertNotFound();

    $this->get('/agenda')->assertOk()->assertSee('Sosialisasi PPDB Kesetaraan');
    $this->get('/galeri')->assertOk()->assertSee('Suasana Kelas Tutorial Malam Paket C');
    $this->get('/unduhan')->assertOk()->assertSee('Brosur Resmi PPDB');
    $this->get('/faq')->assertOk()->assertSee('Apakah ada batasan usia');
    $this->get('/kontak')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Contact/Index')
            ->where('contact.email', 'sekretariat@karsabelajar.id'));
    $this->get('/ppdb')->assertOk()->assertSee('Gelombang 1');

    // Sitemap XML valid memuat program dan berita terbit, tidak memuat draft
    $sitemap = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $sitemap->assertSee('/program/paket-c-setara-sma');
    $sitemap->assertSee('/berita/penerimaan-warga-belajar-baru-2026-2027');
    $sitemap->assertDontSee('rancangan-internal-evaluasi-draft');
});

it('mengunduh berkas publik nyata dan menambah penghitung unduhan di MySQL', function (): void {
    $download = CmsDownload::query()->where('slug', 'brosur-ppdb-2026-2027')->firstOrFail();
    $initialCount = $download->download_count;

    $response = $this->get("/unduhan/{$download->slug}/berkas");
    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/pdf');

    expect($download->fresh()->download_count)->toBe($initialCount + 1);
});

it('memverifikasi keaslian dokumen QR publik untuk status valid, dicabut, dan tidak terdaftar', function (): void {
    $valid = DocumentVerification::query()->where('verification_code', 'KRS-2026-VALID001')->firstOrFail();
    $beforeScan = $valid->scan_count;

    $this->get('/verifikasi')->assertOk();
    $this->get('/verifikasi/KRS-2026-VALID001')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('verification.holder_name', 'Fajar Nugroho')
            ->where('verification.document_number', '421.9/018/SKL-PKBM/VI/2026')
            ->where('verification.status', 'valid'));

    expect($valid->fresh()->scan_count)->toBe($beforeScan + 1);

    $this->get('/verifikasi/KRS-2026-REVOKED02')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('verification.status', 'dicabut'));

    $this->get('/verifikasi/KODE-PALSU-9999')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Verification/Show')
            ->where('searchedCode', 'KODE-PALSU-9999')
            ->where('verification', null));
});

it('menyimpan pesan kontak masyarakat dengan nomor tiket unik dan menerapkan rate limiting', function (): void {
    $payload = [
        'sender_name' => 'Rudi Hartono',
        'sender_phone' => '081234567890',
        'sender_email' => 'rudi@example.id',
        'subject' => 'Pertanyaan Pendaftaran Paket B',
        'message' => 'Mohon informasi syarat berkas dan jadwal belajar malam untuk program Paket B.',
    ];

    $this->post('/kontak', $payload)
        ->assertRedirect()
        ->assertSessionHas('ticketCode');

    $saved = PublicInquiry::query()->where('sender_name', 'Rudi Hartono')->first();
    expect($saved)->not->toBeNull()
        ->and($saved->ticket_code)->toStartWith('PSN-')
        ->and($saved->status)->toBe('baru');

    // Kirim 4 lagi hingga batas 5/10 menit tercapai, permintaan ke-6 wajib 429
    for ($i = 0; $i < 4; $i++) {
        $this->post('/kontak', $payload)->assertRedirect();
    }

    $this->post('/kontak', $payload)->assertStatus(429);
});

it('menyaring pencarian berita publik secara akurat', function (): void {
    CmsPost::query()->where('slug', 'workshop-desain-kemasan-umkm')->firstOrFail();

    $response = $this->get('/berita?cari=Kemasan&jenis=berita')->assertOk();
    $response->assertSee('Workshop Desain Kemasan Produk UMKM');
    $response->assertDontSee('Penerimaan Warga Belajar Baru Gelombang 1');
});

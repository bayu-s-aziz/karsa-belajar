<?php

use App\Models\AlumniTestimonial;
use App\Models\AlumniTracer;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('mengelola Tracer Study alumni, menegakkan RBAC & validasi status lulus, serta menyinkronkan kurasi testimoni ke Website Publik', function (): void {
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $wbRizky = User::query()->where('username', '202603001')->firstOrFail();

    $activeStudent = Student::query()->where('nis_local', '202603001')->firstOrFail();
    $alumnus = Student::query()->where('status', 'lulus')->orderBy('id')->firstOrFail();

    // 1. RBAC: Bendahara dilarang; Staf TU hanya baca (alumni.view); Admin CMS boleh kelola (alumni.manage)
    $this->actingAs($bendahara)->get('/admin/alumni-tracer')->assertForbidden();
    $this->actingAs($stafTu)
        ->get('/admin/alumni-tracer')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Alumni/TracerIndex')
            ->where('canManage', false));

    $this->actingAs($stafTu)
        ->post("/admin/alumni-tracer/{$alumnus->id}", [
            'activity_status' => 'bekerja',
        ])
        ->assertForbidden();

    // 2. Validasi: WB yang masih berstatus 'aktif' tidak boleh dicatat ke Tracer Study
    $this->actingAs($adminCms)
        ->post("/admin/alumni-tracer/{$activeStudent->id}", [
            'activity_status' => 'bekerja',
            'destination_institution' => 'PT Uji Coba',
        ])
        ->assertSessionHasErrors('student_id');

    // 3. Kurasi testimoni ke Website Publik (/)
    $uniqueQuote = 'Kurikulum kesetaraan Karsa Belajar benar-benar fleksibel dan mengantarkan saya lolos kuliah negeri.';
    $this->actingAs($adminCms)
        ->post("/admin/alumni-tracer/{$alumnus->id}", [
            'graduation_year' => 2026,
            'activity_status' => 'lanjut_pendidikan',
            'destination_institution' => 'Universitas Negeri Yogyakarta',
            'position_or_major' => 'S1 Pendidikan Luar Sekolah',
            'city' => 'Yogyakarta',
            'skill_relevance' => 'sangat_relevan',
            'income_bracket' => 'belum_berpenghasilan',
            'testimonial_quote' => $uniqueQuote,
            'publish_to_website' => true,
        ])
        ->assertRedirect();

    $tracer = AlumniTracer::query()->where('student_id', $alumnus->id)->firstOrFail();
    expect($tracer->is_featured_testimonial)->toBeTrue()
        ->and($tracer->alumni_testimonial_id)->not->toBeNull();

    $testimonial = AlumniTestimonial::query()->findOrFail($tracer->alumni_testimonial_id);
    expect($testimonial->is_published)->toBeTrue()
        ->and($testimonial->quote_text)->toBe($uniqueQuote);

    // Pastikan tampil di halaman publik Beranda (/)
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Home')
            ->where('testimonials', fn ($list): bool => collect($list)->contains('quote_text', $uniqueQuote)));

    // 4. Batalkan penayangan ke Website Publik
    $this->actingAs($adminCms)
        ->post("/admin/alumni-tracer/{$alumnus->id}", [
            'graduation_year' => 2026,
            'activity_status' => 'lanjut_pendidikan',
            'destination_institution' => 'Universitas Negeri Yogyakarta',
            'position_or_major' => 'S1 Pendidikan Luar Sekolah',
            'testimonial_quote' => $uniqueQuote,
            'publish_to_website' => false,
        ])
        ->assertRedirect();

    expect($testimonial->fresh()->is_published)->toBeFalse();

    // 5. Anti-IDOR portal /belajar: WB aktif tidak bisa mengisi tracer milik alumni lain
    $this->actingAs($wbRizky)
        ->post('/belajar/persuratan/tracer-alumni', [
            'student_id' => $alumnus->id,
            'activity_status' => 'wirausaha',
        ])
        ->assertForbidden();
});

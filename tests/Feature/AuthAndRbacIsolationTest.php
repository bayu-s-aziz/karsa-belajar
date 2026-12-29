<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('mengautentikasi pengguna menggunakan email maupun username dan mengarahkan ke portal sesuai role', function (): void {
    // Login Ketua PKBM via email -> /admin
    $this->post('/login', [
        'identity' => 'ketua@karsabelajar.id',
        'password' => 'Password123!',
    ])->assertRedirect('/admin');

    $this->post('/logout')->assertRedirect('/');

    // Login Tutor via username -> /tutor
    $this->post('/login', [
        'identity' => 'tutor.budi',
        'password' => 'Password123!',
    ])->assertRedirect('/tutor');

    $this->post('/logout')->assertRedirect('/');

    // Login Warga Belajar via NIS (username) -> /belajar
    $this->post('/login', [
        'identity' => '202603001',
        'password' => 'Password123!',
    ])->assertRedirect('/belajar');
});

it('menolak login akun yang berstatus nonaktif', function (): void {
    $user = User::query()->where('username', 'staf.tu')->firstOrFail();
    $user->update(['is_active' => false]);

    $this->post('/login', [
        'identity' => 'staf.tu',
        'password' => 'Password123!',
    ])->assertSessionHasErrors('identity');

    $this->assertGuest();
});

it('menegakkan isolasi hak akses lintas portal dan antar-role dengan status 403 Forbidden', function (): void {
    $wb = User::query()->where('username', '202603001')->firstOrFail();
    $tutor = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
    $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();

    // Warga Belajar dilarang masuk /admin dan /tutor
    $this->actingAs($wb)->get('/belajar')->assertOk();
    $this->actingAs($wb)->get('/admin')->assertForbidden();
    $this->actingAs($wb)->get('/tutor')->assertForbidden();

    // Tutor dilarang masuk /admin dan /belajar
    $this->actingAs($tutor)->get('/tutor')->assertOk();
    $this->actingAs($tutor)->get('/admin')->assertForbidden();
    $this->actingAs($tutor)->get('/belajar')->assertForbidden();

    // Admin CMS boleh masuk /admin dan kelola artikel, tapi dilarang akses pengguna & audit log
    $this->actingAs($adminCms)->get('/admin')->assertOk();
    $this->actingAs($adminCms)->get('/admin/cms/artikel')->assertOk();
    $this->actingAs($adminCms)->get('/admin/pengguna')->assertForbidden();
    $this->actingAs($adminCms)->get('/admin/audit-log')->assertForbidden();

    // Staf TU boleh kelola sarpras & kotak pesan, tapi dilarang kelola pengguna & artikel CMS
    $this->actingAs($stafTu)->get('/admin/sarpras')->assertOk();
    $this->actingAs($stafTu)->get('/admin/kotak-pesan')->assertOk();
    $this->actingAs($stafTu)->get('/admin/pengguna')->assertForbidden();
    $this->actingAs($stafTu)->get('/admin/cms/artikel')->assertForbidden();

    // Ketua PKBM memiliki akses penuh pengguna dan audit log
    $this->actingAs($ketua)->get('/admin/pengguna')->assertOk();
    $this->actingAs($ketua)->get('/admin/audit-log')->assertOk();
});

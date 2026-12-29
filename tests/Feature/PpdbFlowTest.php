<?php

use App\Models\DocumentVerification;
use App\Models\EducationProgram;
use App\Models\PpdbApplication;
use App\Models\PpdbWave;
use App\Models\PrivateDocument;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    config()->set('honeypot.enabled', false);
});

it('memproses pendaftaran PPDB online ke private storage, cek status publik, bukti PDF signed, hingga konversi ke Buku Induk WB', function (): void {
    $wave = PpdbWave::query()->where('code', 'PPDB-2026-G1')->firstOrFail();
    $program = EducationProgram::query()->where('code', 'PAKET_C')->firstOrFail();
    $level = $program->levels()->firstOrFail();
    $studyGroup = StudyGroup::query()->where('code', 'RMB-PC-E1')->firstOrFail();

    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);

    $kkFile = UploadedFile::fake()->createWithContent('kartu-keluarga-andi.png', $pngBytes);
    $aktaFile = UploadedFile::fake()->createWithContent('akta-lahir-andi.png', $pngBytes);
    $pasFoto = UploadedFile::fake()->image('pas-foto-andi.jpg', 300, 400);

    $response = $this->post('/ppdb', [
        'ppdb_wave_id' => $wave->id,
        'education_program_id' => $program->id,
        'target_program_level_id' => $level->id,
        'applicant_type' => 'reguler',
        'preferred_learning_mode' => 'tutorial',
        'full_name' => 'Andi Setiawan',
        'nik' => '3273991205040091',
        'kk_number' => '3273990101010091',
        'nisn' => '0047788991',
        'gender' => 'L',
        'birth_place' => 'Bandung',
        'birth_date' => '2004-05-12',
        'religion' => 'Islam',
        'marital_status' => 'belum_kawin',
        'occupation' => 'Karyawan Percetakan',
        'phone' => '081299001122',
        'email' => 'andi.setiawan@example.id',
        'address' => 'Jl. Cibaduyut Raya No. 45',
        'city' => 'Kota Bandung',
        'province' => 'Jawa Barat',
        'guardian_name' => 'Darmawan Setiawan',
        'guardian_relationship' => 'ayah',
        'guardian_phone' => '081299001100',
        'economic_condition' => 'dhuafa',
        'doc_kk' => $kkFile,
        'doc_akta_lahir' => $aktaFile,
        'doc_pas_foto' => $pasFoto,
    ]);

    $application = PpdbApplication::query()->where('nik', '3273991205040091')->firstOrFail();

    $response->assertRedirect(route('public.ppdb.status.index', ['nomor' => $application->registration_number]));
    expect($application->status)->toBe('menunggu_verifikasi')
        ->and($application->entry_channel)->toBe('online');

    // Seluruh dokumen sensitif WAJIB di local/private disk, TIDAK di public disk
    $docs = $application->documents()->get();
    expect($docs)->toHaveCount(3);
    foreach ($docs as $doc) {
        expect($doc->disk)->toBe('local')
            ->and(Storage::disk('local')->exists($doc->storage_path))->toBeTrue()
            ->and(Storage::disk('public')->exists($doc->storage_path))->toBeFalse();
    }

    // Verifikasi QR publik untuk bukti pendaftaran langsung valid
    $qrCode = 'KRS-'.str_replace('-', '', $application->registration_number);
    expect(DocumentVerification::query()->where('verification_code', $qrCode)->exists())->toBeTrue();
    $this->get("/verifikasi/{$qrCode}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('verification.status', 'valid')
            ->where('verification.holder_name', 'Andi Setiawan'));

    // Cek status dengan tanggal lahir salah ditolak
    $this->post('/ppdb/cek-status', [
        'registration_number' => $application->registration_number,
        'birth_date' => '1999-01-01',
    ])->assertSessionHasErrors('registration_number');

    // Cek status dengan kombinasi valid menampilkan NIK tersamarkan & signed PDF URL
    $this->post('/ppdb/cek-status', [
        'registration_number' => $application->registration_number,
        'birth_date' => '2004-05-12',
    ])->assertRedirect(route('public.ppdb.status.index', ['nomor' => $application->registration_number]));

    $this->get(route('public.ppdb.status.index', ['nomor' => $application->registration_number]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Ppdb/Status')
            ->where('result.full_name', 'Andi Setiawan')
            ->where('result.masked_nik', '327399********91')
            ->where('result.status', 'menunggu_verifikasi'));

    // Bukti PDF tanpa signature wajib 403, dengan Temporary Signed URL berhasil menghasilkan PDF valid
    $this->get("/ppdb/bukti/{$application->registration_number}")->assertForbidden();
    $signedPdfUrl = URL::temporarySignedRoute(
        'public.ppdb.proof-pdf',
        now()->addMinutes(15),
        ['registrationNumber' => $application->registration_number],
    );
    $pdfResp = $this->get($signedPdfUrl)->assertOk();
    $pdfResp->assertHeader('Content-Type', 'application/pdf');
    expect($pdfResp->getContent())->toStartWith('%PDF-');

    // Operator meminta revisi berkas -> calon WB mengunggah ulang KK -> status kembali menunggu_verifikasi
    $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
    $kkDoc = $application->documents()->where('category', 'kk')->firstOrFail();

    $this->actingAs($operator)
        ->post("/admin/ppdb/{$application->id}/verifikasi", [
            'status' => 'perlu_revisi',
            'revision_notes' => 'Mohon unggah ulang KK yang tidak buram.',
            'assigned_program_level_id' => $level->id,
            'document_reviews' => [
                ['id' => $kkDoc->id, 'verification_status' => 'perlu_revisi', 'verification_notes' => 'Buram'],
            ],
        ])
        ->assertRedirect();

    expect($application->fresh()->status)->toBe('perlu_revisi');

    $revisedKk = UploadedFile::fake()->createWithContent('kk-andi-revisi.png', $pngBytes);
    $this->post("/ppdb/cek-status/{$application->registration_number}/revisi", [
        'doc_kk' => $revisedKk,
    ])->assertRedirect();

    expect($application->fresh()->status)->toBe('menunggu_verifikasi')
        ->and(PrivateDocument::query()->find($kkDoc->id))->toBeNull();

    // Operator menyetujui & mengonversi menjadi Buku Induk Warga Belajar
    $this->actingAs($operator)
        ->post("/admin/ppdb/{$application->id}/verifikasi", [
            'status' => 'diterima',
            'assigned_program_level_id' => $level->id,
            'assigned_study_group_id' => $studyGroup->id,
        ])
        ->assertRedirect();

    $this->actingAs($operator)
        ->post("/admin/ppdb/{$application->id}/konversi", [
            'create_portal_account' => true,
        ])
        ->assertRedirect();

    $application->refresh();
    expect($application->status)->toBe('dikonversi_wb')
        ->and($application->converted_student_id)->not->toBeNull();

    $student = Student::query()->with(['documents', 'guardians', 'user', 'statusHistories', 'enrollments'])->findOrFail($application->converted_student_id);
    expect($student->full_name)->toBe('Andi Setiawan')
        ->and($student->current_study_group_id)->toBe($studyGroup->id)
        ->and($student->documents)->toHaveCount(3)
        ->and($student->guardians)->toHaveCount(1)
        ->and($student->statusHistories)->toHaveCount(1)
        ->and($student->enrollments)->toHaveCount(1)
        ->and($student->user)->not->toBeNull()
        ->and($student->user->username)->toBe($student->nis_local);
});

it('memblokir peran tanpa izin PPDB dari modul manajemen PPDB admin', function (): void {
    $adminCms = User::query()->where('username', 'admin.cms')->firstOrFail();
    $tutor = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $app = PpdbApplication::query()->where('registration_number', 'PPDB-2026-0001')->firstOrFail();

    $this->actingAs($adminCms)->get('/admin/ppdb')->assertForbidden();
    $this->actingAs($adminCms)->post("/admin/ppdb/{$app->id}/verifikasi", ['status' => 'diterima'])->assertForbidden();
    $this->actingAs($tutor)->get('/admin/ppdb')->assertForbidden();
});

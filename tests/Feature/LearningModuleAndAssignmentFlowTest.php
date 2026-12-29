<?php

use App\Enums\UserRole;
use App\Models\AssignmentSubmission;
use App\Models\LearningAssignment;
use App\Models\LearningModule;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('mengunggah modul PDF privat, menyembunyikan draft/rombel lain dari WB, memproses pengumpulan & penilaian, serta menegakkan Anti-IDOR', function (): void {
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $rizkyUser = User::query()->where('username', '202603001')->firstOrFail();
    $waliPaketB = User::query()->where('username', 'wali.rahmat')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();
    $privateService = app(PrivateDocumentService::class);

    $pcMtk = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PC-E1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PC-MTK'))
        ->firstOrFail();

    $pdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    $modulePdf = UploadedFile::fake()->createWithContent('modul-baru-trigonometri.pdf', $pdfContent);

    // 1. Tutor mengunggah modul ajar PDF -> WAJIB masuk storage/app/private (local), BUKAN public
    $this->actingAs($tutorBudi)
        ->post('/tutor/modul', [
            'teaching_assignment_id' => $pcMtk->id,
            'unit_label' => 'Modul 3',
            'title' => 'Trigonometri Praktis Pengukuran Lahan',
            'description' => 'Panduan trigonometri dasar untuk pengukuran lapangan.',
            'learning_mode' => 'mandiri',
            'external_video_url' => 'https://www.youtube.com/watch?v=example123',
            'is_published' => true,
            'module_file' => $modulePdf,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $createdModule = LearningModule::query()
        ->with('attachmentDocument')
        ->where('title', 'Trigonometri Praktis Pengukuran Lahan')
        ->firstOrFail();

    expect($createdModule->attachmentDocument)->not->toBeNull()
        ->and($createdModule->attachmentDocument->disk)->toBe('local')
        ->and(Storage::disk('local')->exists($createdModule->attachmentDocument->storage_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($createdModule->attachmentDocument->storage_path))->toBeFalse();

    // 2. WB Paket C (Rizky) melihat modul terbit Paket C, TIDAK melihat modul draft atau modul Paket B
    $wbMaterials = $this->actingAs($rizkyUser)
        ->get('/belajar/modul-tugas')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('belajar/Materials/Index'));

    $wbMaterials->assertSee('Trigonometri Praktis Pengukuran Lahan');
    $wbMaterials->assertDontSee('Rancangan Modul Barisan');
    $wbMaterials->assertDontSee('Memahami SPLDV Melalui Soal Cerita');

    // Signed URL modul Paket C: Rizky diizinkan (200 + private Cache-Control), Wali Paket B ditolak 403!
    $moduleSignedUrl = $privateService->temporarySignedUrl($createdModule->attachmentDocument, 15);
    $okResp = $this->actingAs($rizkyUser)->get($moduleSignedUrl)->assertOk();
    expect((string) $okResp->headers->get('Cache-Control'))->toContain('private');
    $this->actingAs($waliPaketB)->get($moduleSignedUrl)->assertForbidden();

    // 3. WB mengumpulkan tugas terbuka (Latihan Mandiri 2) dengan lampiran PDF privat
    $openTask = LearningAssignment::query()
        ->where('title', 'Latihan Mandiri 2: Penerapan Eksponen pada Tabungan & Angsuran')
        ->firstOrFail();

    $answerPdf = UploadedFile::fake()->createWithContent('jawaban-eksponen-rizky.pdf', $pdfContent);

    $this->actingAs($rizkyUser)
        ->post("/belajar/tugas/{$openTask->id}/kumpul", [
            'answer_text' => 'Berikut jawaban 3 studi kasus pertumbuhan tabungan bulanan.',
            'attachment_file' => $answerPdf,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $submission = AssignmentSubmission::query()
        ->with('attachmentDocument')
        ->where('learning_assignment_id', $openTask->id)
        ->where('student_id', $rizkyUser->student->id)
        ->firstOrFail();

    expect($submission->attachmentDocument)->not->toBeNull()
        ->and($submission->attachmentDocument->disk)->toBe('local')
        ->and($submission->status)->toBe('dikumpulkan');

    // 4. Anti-IDOR pada berkas jawaban & penilaian:
    // - Wali Paket B tidak boleh mengakses Signed URL jawaban Rizky maupun mengirim POST kumpul tugas
    $submissionSignedUrl = $privateService->temporarySignedUrl($submission->attachmentDocument, 15);
    $this->actingAs($waliPaketB)->get($submissionSignedUrl)->assertForbidden();
    $this->actingAs($waliPaketB)->post("/belajar/tugas/{$openTask->id}/kumpul", [
        'answer_text' => 'Percobaan wali mengirim tugas',
    ])->assertForbidden();

    // - Tutor lain (tidak mengampu kelas PC-MTK) ditolak 403 saat membuka berkas jawaban atau menilai
    $otherTutorUser = User::query()->create([
        'name' => 'Tutor Lain',
        'username' => 'tutor.lain.test',
        'email' => 'tutor.lain.test@karsabelajar.id',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ])->fresh();
    $otherTutorUser->syncRoles([UserRole::Tutor->value]);

    $this->actingAs($otherTutorUser)->get($submissionSignedUrl)->assertForbidden();
    $this->actingAs($otherTutorUser)
        ->post("/tutor/tugas/{$openTask->id}/penilaian/{$submission->id}", [
            'status' => 'dinilai',
            'score' => 50,
        ])
        ->assertForbidden();

    // 5. Tutor pengampu (tutor.budi) dapat melihat berkas jawaban (200) dan memberi nilai 94 + umpan balik
    $this->actingAs($tutorBudi)->get($submissionSignedUrl)->assertOk();
    $this->actingAs($tutorBudi)
        ->post("/tutor/tugas/{$openTask->id}/penilaian/{$submission->id}", [
            'status' => 'dinilai',
            'score' => 94,
            'tutor_feedback' => 'Langkah eksponen runtut dan kesimpulan sangat jelas.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $submission->refresh();
    expect($submission->status)->toBe('dinilai')
        ->and((float) $submission->score)->toBe(94.0);

    // 6. Penegakan tenggat waktu saat allow_late_submission = false
    $closedTask = LearningAssignment::query()->create([
        'teaching_assignment_id' => $pcMtk->id,
        'title' => 'Kuis Singkat Tenggat Ketat',
        'instructions' => 'Kumpulkan sebelum batas waktu berakhir.',
        'learning_mode' => 'mandiri',
        'due_at' => now()->subHours(2),
        'max_score' => 100,
        'allow_late_submission' => false,
        'is_published' => true,
        'created_by' => $tutorBudi->id,
    ]);

    $this->actingAs($rizkyUser)
        ->post("/belajar/tugas/{$closedTask->id}/kumpul", [
            'answer_text' => 'Jawaban terlambat',
        ])
        ->assertSessionHasErrors('answer_text');
});

it('menampilkan jadwal 3 modus dan rekap kehadiran riil di portal /belajar', function (): void {
    $rizkyUser = User::query()->where('username', '202603001')->firstOrFail();

    $this->actingAs($rizkyUser)
        ->get('/belajar/jadwal-kehadiran')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('belajar/ScheduleAttendance')
            ->where('overallAttendance.rate', 100)
            ->has('schedules', 6));
});

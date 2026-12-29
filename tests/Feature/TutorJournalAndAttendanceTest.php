<?php

use App\Models\Semester;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('mencatat jurnal pertemuan dan presensi massal WB secara akurat tanpa membocorkan NIK serta terpantau di /admin', function (): void {
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $bendahara = User::query()->where('username', 'bendahara.pkbm')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();

    $pcMtk = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PC-E1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PC-MTK'))
        ->firstOrFail();

    // Form input jurnal tidak boleh membocorkan NIK mentah WB
    $createPage = $this->actingAs($tutorBudi)
        ->get("/tutor/jurnal/tambah?teaching_assignment_id={$pcMtk->id}")
        ->assertOk();
    $createPage->assertDontSee('3273010101100001');

    $activeStudents = Student::query()
        ->where('current_study_group_id', $pcMtk->study_group_id)
        ->where('status', 'aktif')
        ->orderBy('id')
        ->get();

    $attendancesPayload = $activeStudents->values()->map(static function (Student $st, int $idx): array {
        $status = match ($idx) {
            0 => 'izin',
            1 => 'sakit',
            2 => 'alfa',
            default => 'hadir',
        };

        return [
            'student_id' => $st->id,
            'status' => $status,
            'note' => $status === 'izin' ? 'Izin dinas shift kerja' : '',
        ];
    })->all();

    $this->actingAs($tutorBudi)
        ->post('/tutor/jurnal', [
            'teaching_assignment_id' => $pcMtk->id,
            'meeting_number' => 3,
            'session_date' => now()->toDateString(),
            'starts_time' => '18:30',
            'ends_time' => '20:30',
            'learning_mode' => 'tutorial',
            'duration_hours' => 2.5,
            'topic' => 'Evaluasi Latihan BEP dan Margin Usaha Mikro',
            'activity_summary' => 'Pembahasan hasil pengerjaan Lembar Kerja 1 dan simulasi harga jual.',
            'attendances' => $attendancesPayload,
        ])
        ->assertRedirect();

    $journal = TeachingJournal::query()
        ->where('teaching_assignment_id', $pcMtk->id)
        ->where('meeting_number', 3)
        ->firstOrFail();

    expect($journal->present_count)->toBe($activeStudents->count() - 3)
        ->and($journal->excused_count)->toBe(1)
        ->and($journal->sick_count)->toBe(1)
        ->and($journal->absent_count)->toBe(1)
        ->and($journal->attendances()->count())->toBe($activeStudents->count());

    // Bendahara dapat memantau realisasi jam mengajar di /admin/akademik/presensi-jurnal
    $this->actingAs($bendahara)
        ->get('/admin/akademik/presensi-jurnal')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Academic/AttendanceMonitoring')
            ->where('summary.total_sessions', 6));
});

it('mencegah IDOR saat tutor mencoba mencatat atau mengubah jurnal kelas milik tutor lain', function (): void {
    $tutorBudi = User::query()->where('username', 'tutor.budi')->firstOrFail();
    $semester = Semester::query()->where('is_active', true)->firstOrFail();

    // PC-BIND diampu oleh Siti Nurhaliza Rahmawati, BUKAN tutor.budi
    $otherAssignment = TeachingAssignment::query()
        ->where('semester_id', $semester->id)
        ->whereHas('studyGroup', fn ($q) => $q->where('code', 'RMB-PC-E1'))
        ->whereHas('subject', fn ($q) => $q->where('code', 'PC-BIND'))
        ->firstOrFail();

    $otherJournal = TeachingJournal::query()
        ->where('teaching_assignment_id', $otherAssignment->id)
        ->firstOrFail();

    $student = Student::query()
        ->where('current_study_group_id', $otherAssignment->study_group_id)
        ->where('status', 'aktif')
        ->firstOrFail();

    $this->actingAs($tutorBudi)
        ->get("/tutor/jurnal/tambah?teaching_assignment_id={$otherAssignment->id}")
        ->assertForbidden();

    $this->actingAs($tutorBudi)
        ->post('/tutor/jurnal', [
            'teaching_assignment_id' => $otherAssignment->id,
            'session_date' => now()->toDateString(),
            'learning_mode' => 'tutorial',
            'duration_hours' => 2,
            'topic' => 'Percobaan Akses Tidak Sah',
            'activity_summary' => 'Harus ditolak 403.',
            'attendances' => [['student_id' => $student->id, 'status' => 'hadir']],
        ])
        ->assertForbidden();

    $this->actingAs($tutorBudi)
        ->get("/tutor/jurnal/{$otherJournal->id}/ubah")
        ->assertForbidden();
});

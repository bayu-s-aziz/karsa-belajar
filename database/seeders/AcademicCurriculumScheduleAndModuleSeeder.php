<?php

namespace Database\Seeders;

use App\Models\AssignmentSubmission;
use App\Models\ClassSchedule;
use App\Models\CurriculumSkkAllocation;
use App\Models\Facility;
use App\Models\LearningAssignment;
use App\Models\LearningModule;
use App\Models\ProgramLevel;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Illuminate\Database\Seeder;

class AcademicCurriculumScheduleAndModuleSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::query()->where('is_active', true)->firstOrFail();
        $tutorBudiUser = User::query()->where('username', 'tutor.budi')->firstOrFail();
        $operatorUser = User::query()->where('username', 'operator.dapodik')->firstOrFail();
        $privateDocuments = app(PrivateDocumentService::class);

        $levels = ProgramLevel::query()->get()->keyBy('code');
        $subjects = Subject::query()->get()->keyBy('code');
        $groups = StudyGroup::query()->get()->keyBy('code');

        // 1. Pemetaan Kurikulum Merdeka & Alokasi SKK per Fase
        $allocationsConfig = [
            ['PA-FASE-C', 'PA-BIND', 4, 2.0, 1.0, 1.0, 'Membaca pemahaman teks informasi, menulis paragraf narasi/deskripsi, dan menyampaikan gagasan secara santun.'],
            ['PA-FASE-C', 'PA-MTK', 4, 2.0, 1.0, 1.0, 'Operasi hitung pecahan, pengukuran bangun datar/ruang sederhana, dan pemecahan masalah transaksi harian.'],
            ['PA-FASE-C', 'PA-PBD', 2, 1.0, 1.0, 0.5, 'Proyek pemberdayaan kemandirian, kepedulian lingkungan sekitar, dan kerajinan tangan dasar.'],
            ['PB-FASE-D8', 'PB-BIND', 4, 1.0, 1.5, 1.5, 'Menganalisis teks eksposisi, teks prosedur layanan publik, serta menyusun ringkasan dan surat resmi.'],
            ['PB-FASE-D8', 'PB-MTK', 4, 1.0, 1.5, 1.5, 'Sistem persamaan linear dua variabel, teorema Pythagoras, serta pengolahan data statistik dasar.'],
            ['PB-FASE-D8', 'PB-BING', 3, 1.0, 1.0, 1.0, 'Komunikasi lisan dan tulisan fungsional sehari-hari, perkenalan diri, serta memahami petunjuk kerja sederhana.'],
            ['PB-FASE-D8', 'PB-IPA', 3, 1.0, 1.0, 1.0, 'Pemahaman sistem organ, energi dalam kehidupan, dan praktik pengamatan sains lingkungan sekitar.'],
            ['PC-FASE-E', 'PC-MTK', 4, 1.0, 1.5, 1.5, 'Eksponen, logaritma, barisan/deret, serta penerapan fungsi linear pada perhitungan HPP dan margin UMKM.'],
            ['PC-FASE-E', 'PC-BIND', 4, 1.0, 1.5, 1.5, 'Menyusun teks laporan hasil observasi, proposal kegiatan/usaha, dan negosiasi profesional secara runtut.'],
            ['PC-FASE-E', 'PC-BING', 3, 0.5, 1.5, 1.0, 'Komunikasi bahasa Inggris dunia kerja, menyusun CV singkat, dan membaca teks prosedural industri.'],
            ['PC-FASE-E', 'PC-EKO', 3, 0.5, 1.5, 1.0, 'Literasi keuangan keluarga, konsep permintaan-penawaran, dan perencanaan usaha mikro berkelanjutan.'],
            ['PC-FASE-E', 'PC-KTR', 3, 1.5, 1.0, 1.0, 'Praktik desain grafis kemasan produk UMKM, pengelolaan dokumen perkantoran, dan etika pemasaran digital.'],
            ['PC-FASE-F12', 'PC-MTK', 4, 1.0, 1.5, 1.5, 'Statistika inferensial dasar, peluang, dan pemodelan matematika persiapan Ujian Pendidikan Kesetaraan (UPK).'],
            ['KAK-USAHA', 'KAK-LIT', 4, 2.5, 1.0, 0.5, 'Membaca fungsional dokumen publik, menulis pembukuan kas harian sederhana, dan berhitung transaksi dagang.'],
            ['LS-TERAPAN', 'LS-BOGA', 4, 3.0, 1.0, 0.5, 'Pengolahan pangan higienis, pengendalian mutu, pengemasan berlabel, dan kalkulasi modal produksi.'],
        ];

        foreach ($allocationsConfig as [$lvlCode, $subCode, $skk, $tm, $tut, $mdr, $cp]) {
            if (! isset($levels[$lvlCode], $subjects[$subCode])) {
                continue;
            }

            CurriculumSkkAllocation::query()->updateOrCreate(
                [
                    'program_level_id' => $levels[$lvlCode]->id,
                    'subject_id' => $subjects[$subCode]->id,
                ],
                [
                    'skk_target' => $skk,
                    'recommended_face_to_face_hours' => $tm,
                    'recommended_tutorial_hours' => $tut,
                    'recommended_independent_hours' => $mdr,
                    'learning_outcomes_summary' => $cp,
                    'is_mandatory' => true,
                ],
            );
        }

        // 2. Jadwal Belajar 3 Modus (Bebas Bentrok — Termasuk Kelas Malam & Akhir Pekan)
        $classrooms = Facility::query()
            ->where('category', 'ruang_belajar')
            ->orderBy('id')
            ->get()
            ->values();
        $workshopRoom = Facility::query()
            ->where('category', 'bengkel_keterampilan')
            ->orderBy('id')
            ->first();

        $room1Id = $classrooms->get(0)?->id;
        $room2Id = $classrooms->get(1)?->id ?? $room1Id;
        $labId = $workshopRoom?->id ?? $room2Id;

        $assignments = TeachingAssignment::query()
            ->where('semester_id', $semester->id)
            ->with(['studyGroup:id,code', 'subject:id,code', 'tutor:id,user_id'])
            ->get()
            ->keyBy(static fn (TeachingAssignment $a): string => ($a->studyGroup?->code ?? '').':'.($a->subject?->code ?? ''));

        $schedulesConfig = [
            // Paket C Fase E (Kelas Malam & Sabtu/Minggu — cocok untuk WB pekerja)
            ['RMB-PC-E1:PC-MTK', 2, '18:30:00', '20:30:00', 'tutorial', $room1Id, null, 'Sesi tutorial malam pembahasan modul numerasi'],
            ['RMB-PC-E1:PC-MTK', 6, '09:00:00', '10:30:00', 'mandiri', null, 'https://belajar.karsabelajar.id/ruang/pc-mtk', 'Pendampingan tugas mandiri daring akhir pekan'],
            ['RMB-PC-E1:PC-BIND', 4, '18:30:00', '20:30:00', 'tutorial', $room1Id, null, 'Workshop penyusunan teks proposal & laporan'],
            ['RMB-PC-E1:PC-BING', 6, '10:30:00', '12:00:00', 'tutorial', $room2Id, null, 'Latihan percakapan bahasa Inggris dunia kerja'],
            ['RMB-PC-E1:PC-EKO', 6, '13:00:00', '14:30:00', 'mandiri', null, 'https://belajar.karsabelajar.id/ruang/pc-eko', 'Studi kasus pembukuan UMKM mandiri'],
            ['RMB-PC-E1:PC-KTR', 7, '09:00:00', '11:30:00', 'tatap_muka', $labId, null, 'Praktik langsung studio desain kemasan'],
            // Paket C Fase F12 (Persiapan UPK)
            ['RMB-PC-F12:PC-MTK', 6, '13:00:00', '15:00:00', 'tutorial', $room1Id, null, 'Bedah kisi-kisi UPK Matematika Paket C'],
            // Paket B Fase D8
            ['RMB-PB-D8:PB-MTK', 3, '15:30:00', '17:30:00', 'tutorial', $room1Id, null, 'Tutorial numerasi Paket B sore'],
            ['RMB-PB-D8:PB-BIND', 1, '15:30:00', '17:30:00', 'tatap_muka', $room1Id, null, 'Kelas tatap muka literasi teks prosedur'],
            ['RMB-PB-D8:PB-IPA', 5, '15:30:00', '17:30:00', 'tatap_muka', $room2Id, null, 'Praktikum sederhana IPA terpadu'],
            // Paket A & Keaksaraan & Life Skills
            ['RMB-PA-C1:PA-BIND', 1, '13:30:00', '15:15:00', 'tatap_muka', $room2Id, null, 'Kelas ramah anak literasi membaca'],
            ['RMB-PA-C1:PA-MTK', 3, '13:30:00', '15:15:00', 'tatap_muka', $room2Id, null, 'Berhitung kontekstual pecahan & bangun datar'],
            ['RMB-KAK-01:KAK-LIT', 2, '14:00:00', '16:00:00', 'tatap_muka', $room2Id, null, 'Kelompok belajar literasi usaha warga'],
            ['RMB-LS-01:LS-BOGA', 7, '13:00:00', '16:00:00', 'tatap_muka', $labId, null, 'Praktik dapur produksi pangan higienis'],
        ];

        $seededSchedules = [];
        foreach ($schedulesConfig as [$key, $day, $start, $end, $mode, $facId, $url, $note]) {
            $assign = $assignments->get($key);
            if (! $assign) {
                continue;
            }

            $schedule = ClassSchedule::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $assign->id,
                    'day_of_week' => $day,
                    'starts_time' => $start,
                ],
                [
                    'facility_id' => $facId,
                    'ends_time' => $end,
                    'learning_mode' => $mode,
                    'meeting_url_or_location' => $url,
                    'notes' => $note,
                    'is_active' => true,
                ],
            );

            $seededSchedules[$key] ??= $schedule;
        }

        // 3. Jurnal Pertemuan & Presensi Nyata Warga Belajar
        $journalsSeed = [
            [
                'key' => 'RMB-PC-E1:PC-MTK',
                'meeting' => 1,
                'date' => now()->subDays(14)->toDateString(),
                'mode' => 'tutorial',
                'duration' => 2.00,
                'topic' => 'Konsep Eksponen dan Aplikasinya pada Pertumbuhan Modal Usaha',
                'summary' => 'Warga Belajar mempraktikkan perhitungan bunga sederhana dan pertumbuhan omzet usaha mikro menggunakan lembar kerja kontekstual.',
                'obstacles' => 'Dua WB izin karena lembur shift malam, modul PDF telah dibagikan di portal.',
            ],
            [
                'key' => 'RMB-PC-E1:PC-MTK',
                'meeting' => 2,
                'date' => now()->subDays(7)->toDateString(),
                'mode' => 'tutorial',
                'duration' => 2.00,
                'topic' => 'Persamaan Linear dan Kalkulasi Harga Pokok Produksi (HPP)',
                'summary' => 'Diskusi kelompok menyusun tabel biaya tetap, biaya variabel, dan titik impas (BEP) untuk produk kuliner rumah tangga.',
                'obstacles' => null,
            ],
            [
                'key' => 'RMB-PC-E1:PC-BIND',
                'meeting' => 1,
                'date' => now()->subDays(10)->toDateString(),
                'mode' => 'tutorial',
                'duration' => 2.00,
                'topic' => 'Struktur Teks Laporan Hasil Observasi Lingkungan Usaha',
                'summary' => 'Latihan menyusun kerangka laporan observasi secara sistematis menggunakan Bahasa Indonesia baku.',
                'obstacles' => null,
            ],
            [
                'key' => 'RMB-PB-D8:PB-MTK',
                'meeting' => 1,
                'date' => now()->subDays(11)->toDateString(),
                'mode' => 'tutorial',
                'duration' => 2.00,
                'topic' => 'Sistem Persamaan Linear Dua Variabel (SPLDV) dalam Transaksi Pasar',
                'summary' => 'Latihan metode substitusi dan eliminasi dengan contoh soal belanja bahan kebutuhan pokok.',
                'obstacles' => null,
            ],
            [
                'key' => 'RMB-PA-C1:PA-BIND',
                'meeting' => 1,
                'date' => now()->subDays(9)->toDateString(),
                'mode' => 'tatap_muka',
                'duration' => 2.00,
                'topic' => 'Membaca Nyaring dan Menemukan Gagasan Pokok Paragraf',
                'summary' => 'Kegiatan membaca bergilir buku cerita rakyat dari koleksi TBM Karsa Aksara dan diskusi isi bacaan.',
                'obstacles' => null,
            ],
        ];

        foreach ($journalsSeed as $item) {
            $assign = $assignments->get($item['key']);
            if (! $assign) {
                continue;
            }

            $groupStudents = Student::query()
                ->where('current_study_group_id', $assign->study_group_id)
                ->where('status', 'aktif')
                ->orderBy('id')
                ->get();

            $present = 0;
            $excused = 0;
            $sick = 0;
            $absent = 0;
            $attPayloads = [];

            foreach ($groupStudents as $idx => $st) {
                // Make sure Rizky Pratama (202603001) & Siti Aisyah (202602002) are always Hadir; add realistic variance on other WB
                if ($st->nis_local === '202603001' || $st->nis_local === '202602002') {
                    $status = 'hadir';
                } elseif ($idx === $groupStudents->count() - 1) {
                    $status = 'alfa';
                } elseif ($idx === $groupStudents->count() - 2 && $item['meeting'] === 1) {
                    $status = 'izin';
                } elseif ($idx === $groupStudents->count() - 3 && $item['meeting'] === 2) {
                    $status = 'sakit';
                } else {
                    $status = 'hadir';
                }

                match ($status) {
                    'hadir' => $present++,
                    'izin' => $excused++,
                    'sakit' => $sick++,
                    'alfa' => $absent++,
                };

                $attPayloads[] = [
                    'student_id' => $st->id,
                    'status' => $status,
                    'note' => $status === 'izin' ? 'Izin lembur kerja' : ($status === 'sakit' ? 'Surat keterangan orang tua' : null),
                ];
            }

            $recorderId = $assign->tutor?->user_id ?? $operatorUser->id;

            $journal = TeachingJournal::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $assign->id,
                    'meeting_number' => $item['meeting'],
                ],
                [
                    'class_schedule_id' => $seededSchedules[$item['key']]?->id,
                    'session_date' => $item['date'],
                    'starts_time' => '18:30:00',
                    'ends_time' => '20:30:00',
                    'learning_mode' => $item['mode'],
                    'duration_hours' => $item['duration'],
                    'topic' => $item['topic'],
                    'activity_summary' => $item['summary'],
                    'obstacles_notes' => $item['obstacles'],
                    'present_count' => $present,
                    'excused_count' => $excused,
                    'sick_count' => $sick,
                    'absent_count' => $absent,
                    'recorded_by' => $recorderId,
                ],
            );

            foreach ($attPayloads as $row) {
                StudentAttendance::query()->updateOrCreate(
                    [
                        'teaching_journal_id' => $journal->id,
                        'student_id' => $row['student_id'],
                    ],
                    [
                        'status' => $row['status'],
                        'note' => $row['note'],
                    ],
                );
            }
        }

        // 4. Bank Modul Digital (PDF di Private Storage + Tautan Video)
        $minimalPdf = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 200] >>endobj\ntrailer<< /Root 1 0 R >>\n%%EOF\n";

        $modulesSeed = [
            [
                'key' => 'RMB-PC-E1:PC-MTK',
                'unit' => 'Modul 1 — Unit 1',
                'title' => 'Numerasi Kontekstual: Eksponen, Persamaan Linear & HPP UMKM',
                'desc' => 'Bahan ajar mandiri Paket C Fase E dilengkapi contoh perhitungan modal usaha, titik impas, dan latihan soal bertahap.',
                'mode' => 'semua',
                'video' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'published' => true,
                'filename' => 'modul-pc-mtk-unit1-hpp-umkm.pdf',
            ],
            [
                'key' => 'RMB-PC-E1:PC-MTK',
                'unit' => 'Modul 2 — Draft Internal',
                'title' => 'Rancangan Modul Barisan & Deret Geometri (Belum Terbit)',
                'desc' => 'Draft penyusunan modul pertemuan bulan depan, belum dipublikasikan ke Warga Belajar.',
                'mode' => 'mandiri',
                'video' => null,
                'published' => false,
                'filename' => 'draft-modul-pc-mtk-unit2.pdf',
            ],
            [
                'key' => 'RMB-PC-E1:PC-BIND',
                'unit' => 'Modul 1 — Unit 2',
                'title' => 'Menulis Laporan Observasi & Proposal Kegiatan Masyarakat',
                'desc' => 'Panduan langkah demi langkah menyusun teks laporan observasi dan proposal usaha yang jelas serta komunikatif.',
                'mode' => 'tutorial',
                'video' => null,
                'published' => true,
                'filename' => 'modul-pc-bind-observasi-proposal.pdf',
            ],
            [
                'key' => 'RMB-PC-E1:PC-KTR',
                'unit' => 'Panduan Praktik 1',
                'title' => 'Desain Kemasan Produk UMKM Ramah Cetak',
                'desc' => 'Panduan ukuran label, komposisi warna, dan informasi wajib pangan olahan untuk tugas proyek keterampilan.',
                'mode' => 'tatap_muka',
                'video' => null,
                'published' => true,
                'filename' => 'modul-pc-ktr-desain-kemasan.pdf',
            ],
            [
                'key' => 'RMB-PB-D8:PB-MTK',
                'unit' => 'Modul 1 — Fase D',
                'title' => 'Memahami SPLDV Melalui Soal Cerita Kehidupan Sehari-hari',
                'desc' => 'Modul belajar mandiri Paket B Kelas VIII dengan ilustrasi soal belanja dan latihan refleksi mandiri.',
                'mode' => 'mandiri',
                'video' => null,
                'published' => true,
                'filename' => 'modul-pb-mtk-spldv.pdf',
            ],
            [
                'key' => 'RMB-PB-D8:PB-BIND',
                'unit' => 'Modul 1 — Fase D',
                'title' => 'Teks Prosedur Layanan Publik & Keselamatan Kerja',
                'desc' => 'Kumpulan contoh teks prosedur autentik serta panduan menulis langkah kerja yang runtut.',
                'mode' => 'tatap_muka',
                'video' => null,
                'published' => true,
                'filename' => 'modul-pb-bind-teks-prosedur.pdf',
            ],
        ];

        $seededModules = [];
        foreach ($modulesSeed as $mod) {
            $assign = $assignments->get($mod['key']);
            if (! $assign) {
                continue;
            }

            $creator = $assign->tutor?->user_id === $tutorBudiUser->id ? $tutorBudiUser : $operatorUser;

            $module = LearningModule::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $assign->id,
                    'title' => $mod['title'],
                ],
                [
                    'unit_label' => $mod['unit'],
                    'description' => $mod['desc'],
                    'learning_mode' => $mod['mode'],
                    'external_video_url' => $mod['video'],
                    'is_published' => $mod['published'],
                    'published_at' => $mod['published'] ? now()->subDays(5) : null,
                    'created_by' => $creator->id,
                ],
            );

            if (! $module->attachment_document_id) {
                $doc = $privateDocuments->storeRawContent(
                    $minimalPdf,
                    $mod['filename'],
                    'application/pdf',
                    'modul_ajar',
                    $module,
                    $creator,
                );
                $module->update(['attachment_document_id' => $doc->id]);
            }

            if ($mod['published']) {
                $seededModules[$mod['key']] ??= $module;
            }
        }

        // 5. Penugasan Belajar & Pengumpulan Contoh
        $pcMtkAssign = $assignments->get('RMB-PC-E1:PC-MTK');
        $pcBindAssign = $assignments->get('RMB-PC-E1:PC-BIND');
        $pbMtkAssign = $assignments->get('RMB-PB-D8:PB-MTK');

        $rizky = Student::query()->where('nis_local', '202603001')->first();

        if ($pcMtkAssign) {
            $task1 = LearningAssignment::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $pcMtkAssign->id,
                    'title' => 'Lembar Kerja 1: Simulasi Perhitungan HPP & Titik Impas UMKM',
                ],
                [
                    'learning_module_id' => $seededModules['RMB-PC-E1:PC-MTK']?->id,
                    'instructions' => "1. Pilih satu produk usaha mikro di sekitar rumah Anda.\n2. Rinci biaya bahan baku (variabel) dan biaya tetap bulanan.\n3. Hitung Harga Pokok Produksi per unit dan jumlah penjualan minimum untuk mencapai titik impas (BEP).\n4. Tuliskan perhitungan pada kolom jawaban atau unggah foto/PDF lembar kerja Anda.",
                    'learning_mode' => 'mandiri',
                    'due_at' => now()->addDays(7),
                    'max_score' => 100,
                    'allow_late_submission' => true,
                    'is_published' => true,
                    'created_by' => $tutorBudiUser->id,
                ],
            );

            $task2 = LearningAssignment::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $pcMtkAssign->id,
                    'title' => 'Latihan Mandiri 2: Penerapan Eksponen pada Tabungan & Angsuran',
                ],
                [
                    'learning_module_id' => $seededModules['RMB-PC-E1:PC-MTK']?->id,
                    'instructions' => 'Kerjakan 3 soal studi kasus pertumbuhan tabungan bulanan pada Modul 1 halaman 18, lalu tuliskan langkah penyelesaian singkat beserta kesimpulannya.',
                    'learning_mode' => 'mandiri',
                    'due_at' => now()->addDays(14),
                    'max_score' => 100,
                    'allow_late_submission' => true,
                    'is_published' => true,
                    'created_by' => $tutorBudiUser->id,
                ],
            );

            if ($rizky) {
                $submission = AssignmentSubmission::query()->updateOrCreate(
                    [
                        'learning_assignment_id' => $task1->id,
                        'student_id' => $rizky->id,
                    ],
                    [
                        'answer_text' => "Produk: Kopi Susu Botol 250ml.\nBiaya Variabel per botol: Rp8.500 (kopi, susu, gula aren, botol, stiker).\nBiaya Tetap bulanan: Rp450.000 (gas, listrik, sewa etalase).\nHarga jual: Rp15.000/botol -> Margin kontribusi Rp6.500/botol.\nTitik Impas (BEP) = 450.000 / 6.500 = 70 botol per bulan.",
                        'submitted_at' => now()->subDays(2),
                        'is_late' => false,
                        'status' => 'dinilai',
                        'score' => 88.00,
                        'tutor_feedback' => 'Perhitungan biaya variabel, margin kontribusi, dan pembulatan BEP ke atas sudah sangat tepat. Pertahankan ketelitian dalam mencantumkan satuan!',
                        'graded_by' => $tutorBudiUser->id,
                        'graded_at' => now()->subDay(),
                    ],
                );

                if (! $submission->attachment_document_id) {
                    $subDoc = $privateDocuments->storeRawContent(
                        $minimalPdf,
                        'jawaban-hpp-rizky-pratama.pdf',
                        'application/pdf',
                        'jawaban_tugas',
                        $submission,
                        $rizky->user ?? $operatorUser,
                    );
                    $submission->update(['attachment_document_id' => $subDoc->id]);
                }
            }

            // Ensure task2 exists cleanly (open for live submission testing)
            unset($task2);
        }

        if ($pcBindAssign) {
            LearningAssignment::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $pcBindAssign->id,
                    'title' => 'Tugas Observasi: Ringkasan Aktivitas Layanan Masyarakat',
                ],
                [
                    'learning_module_id' => $seededModules['RMB-PC-E1:PC-BIND']?->id,
                    'instructions' => 'Susun teks laporan hasil observasi singkat (2–3 paragraf) mengenai kegiatan gotong royong atau usaha warga di lingkungan Anda dengan struktur pernyataan umum dan deskripsi bagian.',
                    'learning_mode' => 'tutorial',
                    'due_at' => now()->addDays(10),
                    'max_score' => 100,
                    'allow_late_submission' => true,
                    'is_published' => true,
                    'created_by' => $operatorUser->id,
                ],
            );
        }

        if ($pbMtkAssign) {
            LearningAssignment::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $pbMtkAssign->id,
                    'title' => 'Lembar Kerja Paket B: Penyelesaian SPLDV Transaksi Warung',
                ],
                [
                    'learning_module_id' => $seededModules['RMB-PB-D8:PB-MTK']?->id,
                    'instructions' => 'Selesaikan dua soal cerita SPLDV pada Modul 1 Paket B menggunakan metode eliminasi atau substitusi.',
                    'learning_mode' => 'mandiri',
                    'due_at' => now()->addDays(9),
                    'max_score' => 100,
                    'allow_late_submission' => true,
                    'is_published' => true,
                    'created_by' => $tutorBudiUser->id,
                ],
            );
        }
    }
}

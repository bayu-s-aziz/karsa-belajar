<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\DocumentSequence;
use App\Models\DocumentVerification;
use App\Models\EducationProgram;
use App\Models\InstitutionProfile;
use App\Models\PpdbApplication;
use App\Models\PpdbWave;
use App\Models\ProgramLevel;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentStatusHistory;
use App\Models\StudyGroup;
use App\Models\StudyGroupEnrollment;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\Tutor;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Illuminate\Database\Seeder;

class PpdbAndAcademicPlacementSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('code', '2026-2027')->firstOrFail();
        $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
        $institution = InstitutionProfile::query()->first();
        $privateDocuments = app(PrivateDocumentService::class);

        // 1. Semesters
        $semesterGanjil = Semester::query()->updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'term_number' => 1],
            [
                'name' => 'Semester Ganjil',
                'starts_on' => '2026-07-13',
                'ends_on' => '2026-12-19',
                'report_date' => '2026-12-19',
                'is_active' => true,
            ],
        );

        Semester::query()->updateOrCreate(
            ['academic_year_id' => $academicYear->id, 'term_number' => 2],
            [
                'name' => 'Semester Genap',
                'starts_on' => '2027-01-04',
                'ends_on' => '2027-06-25',
                'report_date' => '2027-06-25',
                'is_active' => false,
            ],
        );

        $programs = EducationProgram::query()->get()->keyBy('code');
        $levels = ProgramLevel::query()->get()->keyBy('code');
        $tutors = Tutor::query()->get()->keyBy('employee_number');

        // 2. Study Groups (Rombel)
        $studyGroupsConfig = [
            [
                'code' => 'RMB-PA-C1',
                'name' => 'Paket A — Fase C Reguler',
                'program' => 'PAKET_A',
                'level' => 'PA-FASE-C',
                'tutor' => 'TTR-2020-003',
                'mode' => 'tatap_muka',
                'capacity' => 25,
            ],
            [
                'code' => 'RMB-PB-D8',
                'name' => 'Paket B — Fase D Kelas VIII',
                'program' => 'PAKET_B',
                'level' => 'PB-FASE-D8',
                'tutor' => 'TTR-2019-002',
                'mode' => 'tutorial',
                'capacity' => 30,
            ],
            [
                'code' => 'RMB-PC-E1',
                'name' => 'Paket C — Fase E Kelas Malam & Akhir Pekan',
                'program' => 'PAKET_C',
                'level' => 'PC-FASE-E',
                'tutor' => 'TTR-2019-001',
                'mode' => 'tutorial',
                'capacity' => 35,
            ],
            [
                'code' => 'RMB-PC-F12',
                'name' => 'Paket C — Fase F Persiapan UPK',
                'program' => 'PAKET_C',
                'level' => 'PC-FASE-F12',
                'tutor' => 'TTR-2021-004',
                'mode' => 'tutorial',
                'capacity' => 30,
            ],
            [
                'code' => 'RMB-KAK-01',
                'name' => 'Keaksaraan Usaha Mandiri — Kelompok Melati',
                'program' => 'KEAKSARAAN',
                'level' => 'KAK-USAHA',
                'tutor' => 'TTR-2020-003',
                'mode' => 'tatap_muka',
                'capacity' => 20,
            ],
            [
                'code' => 'RMB-LS-01',
                'name' => 'Kursus Kecakapan Hidup — Desain & Tata Boga',
                'program' => 'LIFE_SKILLS',
                'level' => 'LS-TERAPAN',
                'tutor' => 'TTR-2022-005',
                'mode' => 'tatap_muka',
                'capacity' => 25,
            ],
        ];

        $studyGroups = [];
        foreach ($studyGroupsConfig as $cfg) {
            $studyGroups[$cfg['code']] = StudyGroup::query()->updateOrCreate(
                ['code' => $cfg['code']],
                [
                    'academic_year_id' => $academicYear->id,
                    'education_program_id' => $programs[$cfg['program']]->id,
                    'program_level_id' => $levels[$cfg['level']]->id,
                    'homeroom_tutor_id' => $tutors[$cfg['tutor']]?->id,
                    'name' => $cfg['name'],
                    'default_learning_mode' => $cfg['mode'],
                    'capacity' => $cfg['capacity'],
                    'is_active' => true,
                ],
            );
        }

        // 3. Assign all seeded active Students to matching Study Groups + initial history
        $programToGroupCode = [
            $programs['PAKET_A']->id => 'RMB-PA-C1',
            $programs['PAKET_B']->id => 'RMB-PB-D8',
            $programs['PAKET_C']->id => 'RMB-PC-E1',
            $programs['KEAKSARAAN']->id => 'RMB-KAK-01',
            $programs['LIFE_SKILLS']->id => 'RMB-LS-01',
        ];

        $activeStudents = Student::query()->where('status', 'aktif')->get();
        foreach ($activeStudents as $student) {
            $groupCode = $programToGroupCode[$student->education_program_id] ?? 'RMB-PC-E1';
            $group = $studyGroups[$groupCode];

            if ($student->current_study_group_id !== $group->id) {
                $student->update(['current_study_group_id' => $group->id]);
            }

            StudyGroupEnrollment::query()->updateOrCreate(
                ['study_group_id' => $group->id, 'student_id' => $student->id],
                [
                    'enrolled_at' => $student->entry_date->toDateString(),
                    'status' => 'aktif',
                ],
            );

            if (! StudentStatusHistory::query()->where('student_id', $student->id)->exists()) {
                StudentStatusHistory::query()->create([
                    'student_id' => $student->id,
                    'academic_year_id' => $academicYear->id,
                    'previous_status' => null,
                    'new_status' => 'aktif',
                    'from_study_group_id' => null,
                    'to_study_group_id' => $group->id,
                    'effective_date' => $student->entry_date->toDateString(),
                    'reason' => 'Penempatan awal Tahun Ajaran 2026/2027.',
                    'recorded_by' => $operator?->id,
                ]);
            }
        }

        // 4. Subjects (Kurikulum Merdeka Kesetaraan & SKK)
        $subjectsConfig = [
            ['PAKET_A', 'PA-BIND', 'Bahasa Indonesia & Literasi', 'umum', 4],
            ['PAKET_A', 'PA-MTK', 'Matematika & Numerasi Dasar', 'umum', 4],
            ['PAKET_A', 'PA-PBD', 'Pemberdayaan Karakter & Kerajinan', 'pemberdayaan', 2],
            ['PAKET_B', 'PB-BIND', 'Bahasa Indonesia Paket B', 'umum', 4],
            ['PAKET_B', 'PB-MTK', 'Matematika Paket B', 'umum', 4],
            ['PAKET_B', 'PB-BING', 'Bahasa Inggris Komunikasi', 'umum', 3],
            ['PAKET_B', 'PB-IPA', 'Ilmu Pengetahuan Alam Terpadu', 'umum', 3],
            ['PAKET_C', 'PC-MTK', 'Matematika Umum Paket C', 'umum', 4],
            ['PAKET_C', 'PC-BIND', 'Bahasa Indonesia Paket C', 'umum', 4],
            ['PAKET_C', 'PC-BING', 'Bahasa Inggris Paket C', 'umum', 3],
            ['PAKET_C', 'PC-EKO', 'Ekonomi & Kewirausahaan', 'umum', 3],
            ['PAKET_C', 'PC-KTR', 'Keterampilan Desain Grafis & TIK', 'keterampilan', 3],
            ['KEAKSARAAN', 'KAK-LIT', 'Literasi Fungsional & Pencatatan Usaha', 'keaksaraan', 4],
            ['LIFE_SKILLS', 'LS-BOGA', 'Tata Boga Higienis & Pengemasan Produk', 'keterampilan', 4],
        ];

        $subjects = [];
        foreach ($subjectsConfig as $idx => [$progCode, $code, $name, $cat, $skk]) {
            $subjects[$code] = Subject::query()->updateOrCreate(
                ['code' => $code],
                [
                    'education_program_id' => $programs[$progCode]->id,
                    'name' => $name,
                    'group_category' => $cat,
                    'default_skk_weight' => $skk,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ],
            );
        }

        // 5. Teaching Assignments (Semester Ganjil 2026/2027)
        $assignmentsConfig = [
            ['RMB-PC-E1', 'PC-MTK', 'TTR-2019-001', 4, 3.0, 'tutorial'],
            ['RMB-PB-D8', 'PB-MTK', 'TTR-2019-001', 4, 2.5, 'tutorial'],
            ['RMB-PC-F12', 'PC-MTK', 'TTR-2019-001', 4, 2.5, 'tutorial'],
            ['RMB-PB-D8', 'PB-BIND', 'TTR-2019-002', 4, 2.5, 'tutorial'],
            ['RMB-PC-E1', 'PC-BIND', 'TTR-2019-002', 4, 2.5, 'tutorial'],
            ['RMB-PA-C1', 'PA-BIND', 'TTR-2020-003', 4, 3.0, 'tatap_muka'],
            ['RMB-PA-C1', 'PA-MTK', 'TTR-2020-003', 4, 3.0, 'tatap_muka'],
            ['RMB-KAK-01', 'KAK-LIT', 'TTR-2020-003', 4, 4.0, 'tatap_muka'],
            ['RMB-PC-E1', 'PC-BING', 'TTR-2021-004', 3, 2.0, 'tutorial'],
            ['RMB-PC-E1', 'PC-KTR', 'TTR-2022-005', 3, 3.0, 'campuran'],
            ['RMB-LS-01', 'LS-BOGA', 'TTR-2023-006', 4, 4.0, 'tatap_muka'],
            ['RMB-PC-E1', 'PC-EKO', 'TTR-2024-007', 3, 2.0, 'tutorial'],
            ['RMB-PB-D8', 'PB-IPA', 'TTR-2025-008', 3, 2.0, 'tutorial'],
        ];

        foreach ($assignmentsConfig as [$groupCode, $subCode, $tutorCode, $skk, $hours, $mode]) {
            TeachingAssignment::query()->updateOrCreate(
                [
                    'semester_id' => $semesterGanjil->id,
                    'study_group_id' => $studyGroups[$groupCode]->id,
                    'subject_id' => $subjects[$subCode]->id,
                ],
                [
                    'academic_year_id' => $academicYear->id,
                    'tutor_id' => $tutors[$tutorCode]->id,
                    'skk_weight' => $skk,
                    'planned_weekly_hours' => $hours,
                    'learning_mode' => $mode,
                    'is_active' => true,
                ],
            );
        }

        // 6. PPDB Waves
        $wave1 = PpdbWave::query()->updateOrCreate(
            ['code' => 'PPDB-2026-G1'],
            [
                'academic_year_id' => $academicYear->id,
                'name' => 'Gelombang 1 — Tahun Ajaran 2026/2027',
                'registration_start' => '2026-04-01',
                'registration_end' => '2026-07-31',
                'quota' => 100,
                'registration_fee' => 0.00,
                'description' => 'Gelombang utama penerimaan Warga Belajar Paket A, B, C, Keaksaraan, dan Kursus. Bebas biaya pendaftaran.',
                'is_active' => true,
            ],
        );

        PpdbWave::query()->updateOrCreate(
            ['code' => 'PPDB-2026-G2'],
            [
                'academic_year_id' => $academicYear->id,
                'name' => 'Gelombang 2 — Susulan Semester Ganjil',
                'registration_start' => '2026-08-01',
                'registration_end' => '2026-09-30',
                'quota' => 60,
                'registration_fee' => 0.00,
                'description' => 'Gelombang susulan bagi calon Warga Belajar pindahan maupun pekerja muda.',
                'is_active' => false,
            ],
        );

        // 7. Realistic PPDB Applications across all lifecycle statuses
        $rizkyStudent = Student::query()->where('nis_local', '202603001')->first();

        $samplePngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true,
        ) ?: 'PNG_PLACEHOLDER';

        $applicationsData = [
            [
                'registration_number' => 'PPDB-2026-0001',
                'program' => 'PAKET_C',
                'target_level' => 'PC-FASE-E',
                'assigned_level' => null,
                'assigned_group' => null,
                'entry_channel' => 'online',
                'applicant_type' => 'putus_sekolah',
                'full_name' => 'Galang Pradipta',
                'nik' => '3273021406050011',
                'kk_number' => '3273020101010011',
                'nisn' => '0058123401',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => '2005-06-14',
                'occupation' => 'Barista Kedai Kopi',
                'phone' => '081320990001',
                'address' => 'Jl. Cihampelas Gg. Siliwangi No. 14',
                'guardian_name' => 'Mulyana Pradipta',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '081320990101',
                'economic_condition' => 'umum',
                'preferred_learning_mode' => 'tutorial',
                'status' => 'menunggu_verifikasi',
                'revision_notes' => null,
                'rejection_reason' => null,
                'converted_student_id' => null,
                'doc_status' => 'menunggu',
            ],
            [
                'registration_number' => 'PPDB-2026-0002',
                'program' => 'PAKET_B',
                'target_level' => 'PB-FASE-D8',
                'assigned_level' => null,
                'assigned_group' => null,
                'entry_channel' => 'online',
                'applicant_type' => 'pindahan',
                'full_name' => 'Nadia Kusuma Putri',
                'nik' => '3273056103080022',
                'kk_number' => '3273050202020022',
                'nisn' => '0084412202',
                'gender' => 'P',
                'birth_place' => 'Cimahi',
                'birth_date' => '2008-03-21',
                'occupation' => null,
                'phone' => '081320990002',
                'address' => 'Jl. Sarijadi Blok 12 No. 7',
                'guardian_name' => 'Endang Kusuma',
                'guardian_relationship' => 'ibu',
                'guardian_phone' => '081320990102',
                'economic_condition' => 'penerima_bansos',
                'preferred_learning_mode' => 'tatap_muka',
                'status' => 'perlu_revisi',
                'revision_notes' => 'Foto pindaian Kartu Keluarga terpotong di bagian bawah. Mohon unggah ulang KK lengkap beserta surat pindah dari sekolah asal.',
                'rejection_reason' => null,
                'converted_student_id' => null,
                'doc_status' => 'perlu_revisi',
            ],
            [
                'registration_number' => 'PPDB-2026-0003',
                'program' => 'PAKET_C',
                'target_level' => 'PC-FASE-E',
                'assigned_level' => 'PC-FASE-E',
                'assigned_group' => 'RMB-PC-E1',
                'entry_channel' => 'online',
                'applicant_type' => 'reguler',
                'full_name' => 'Samsul Bahri',
                'nik' => '3273080811010033',
                'kk_number' => '3273080303030033',
                'nisn' => '0019928303',
                'gender' => 'L',
                'birth_place' => 'Garut',
                'birth_date' => '2001-11-08',
                'occupation' => 'Teknisi Bengkel Motor',
                'phone' => '081320990003',
                'address' => 'Jl. Kiaracondong No. 118',
                'guardian_name' => 'H. Aceng Bahri',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '081320990103',
                'economic_condition' => 'dhuafa',
                'preferred_learning_mode' => 'tutorial',
                'status' => 'diterima',
                'revision_notes' => null,
                'rejection_reason' => null,
                'converted_student_id' => null,
                'doc_status' => 'valid',
            ],
            [
                'registration_number' => 'PPDB-2026-0004',
                'program' => 'PAKET_A',
                'target_level' => 'PA-FASE-C',
                'assigned_level' => 'PA-FASE-C',
                'assigned_group' => 'RMB-PA-C1',
                'entry_channel' => 'offline_operator',
                'applicant_type' => 'reguler',
                'full_name' => 'Kartika Sari',
                'nik' => '3273105708120044',
                'kk_number' => '3273100404040044',
                'nisn' => null,
                'gender' => 'P',
                'birth_place' => 'Bandung',
                'birth_date' => '2012-08-17',
                'occupation' => null,
                'phone' => '081320990004',
                'address' => 'Jl. Dago Pojok RT 03/05',
                'guardian_name' => 'Sumarni',
                'guardian_relationship' => 'ibu',
                'guardian_phone' => '081320990104',
                'economic_condition' => 'yatim_piatu',
                'preferred_learning_mode' => 'tatap_muka',
                'status' => 'diterima',
                'revision_notes' => null,
                'rejection_reason' => null,
                'converted_student_id' => null,
                'doc_status' => 'valid',
            ],
            [
                'registration_number' => 'PPDB-2026-0005',
                'program' => 'PAKET_C',
                'target_level' => 'PC-FASE-E',
                'assigned_level' => 'PC-FASE-E',
                'assigned_group' => 'RMB-PC-E1',
                'entry_channel' => 'online',
                'applicant_type' => 'reguler',
                'full_name' => 'Rizky Pratama',
                'nik' => '3273010101100001',
                'kk_number' => '3273010102100001',
                'nisn' => '0098400001',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => $rizkyStudent?->birth_date?->toDateString() ?? '2009-01-15',
                'occupation' => 'Warga Belajar',
                'phone' => '081320000001',
                'address' => 'Jl. Sadang Serang Blok 1, Coblong',
                'guardian_name' => 'Agus Pratama',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '081320990105',
                'economic_condition' => 'umum',
                'preferred_learning_mode' => 'tutorial',
                'status' => 'dikonversi_wb',
                'revision_notes' => null,
                'rejection_reason' => null,
                'converted_student_id' => $rizkyStudent?->id,
                'doc_status' => 'valid',
            ],
            [
                'registration_number' => 'PPDB-2026-0006',
                'program' => 'PAKET_C',
                'target_level' => 'PC-FASE-E',
                'assigned_level' => null,
                'assigned_group' => null,
                'entry_channel' => 'online',
                'applicant_type' => 'pindahan',
                'full_name' => 'Bambang Hermawan',
                'nik' => '3273120204070066',
                'kk_number' => null,
                'nisn' => null,
                'gender' => 'L',
                'birth_place' => 'Sumedang',
                'birth_date' => '2007-04-02',
                'occupation' => null,
                'phone' => '081320990006',
                'address' => 'Jl. Soekarno Hatta No. 320',
                'guardian_name' => 'Darmawan',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '081320990106',
                'economic_condition' => 'umum',
                'preferred_learning_mode' => 'mandiri',
                'status' => 'ditolak',
                'revision_notes' => null,
                'rejection_reason' => 'Calon pendaftar belum menyelesaikan jenjang SMP/Paket B yang disyaratkan. Disarankan mendaftar Program Paket B terlebih dahulu.',
                'converted_student_id' => null,
                'doc_status' => 'menunggu',
            ],
        ];

        foreach ($applicationsData as $row) {
            $app = PpdbApplication::query()->updateOrCreate(
                ['registration_number' => $row['registration_number']],
                [
                    'ppdb_wave_id' => $wave1->id,
                    'education_program_id' => $programs[$row['program']]->id,
                    'target_program_level_id' => $levels[$row['target_level']]?->id,
                    'assigned_program_level_id' => $row['assigned_level'] ? $levels[$row['assigned_level']]?->id : null,
                    'assigned_study_group_id' => $row['assigned_group'] ? $studyGroups[$row['assigned_group']]?->id : null,
                    'converted_student_id' => $row['converted_student_id'],
                    'entry_channel' => $row['entry_channel'],
                    'applicant_type' => $row['applicant_type'],
                    'full_name' => $row['full_name'],
                    'nik' => $row['nik'],
                    'kk_number' => $row['kk_number'],
                    'nisn' => $row['nisn'],
                    'gender' => $row['gender'],
                    'birth_place' => $row['birth_place'],
                    'birth_date' => $row['birth_date'],
                    'religion' => 'Islam',
                    'marital_status' => 'belum_kawin',
                    'occupation' => $row['occupation'],
                    'phone' => $row['phone'],
                    'address' => $row['address'],
                    'city' => 'Kota Bandung',
                    'province' => 'Jawa Barat',
                    'preferred_learning_mode' => $row['preferred_learning_mode'],
                    'guardian_name' => $row['guardian_name'],
                    'guardian_relationship' => $row['guardian_relationship'],
                    'guardian_phone' => $row['guardian_phone'],
                    'economic_condition' => $row['economic_condition'],
                    'status' => $row['status'],
                    'revision_notes' => $row['revision_notes'],
                    'rejection_reason' => $row['rejection_reason'],
                    'verified_by' => in_array($row['status'], ['perlu_revisi', 'diterima', 'dikonversi_wb', 'ditolak'], true)
                        ? $operator?->id
                        : null,
                    'verified_at' => in_array($row['status'], ['perlu_revisi', 'diterima', 'dikonversi_wb', 'ditolak'], true)
                        ? now()->subDays(2)
                        : null,
                ],
            );

            // Seed realistic private documents on local disk (NEVER public disk)
            if ($app->documents()->count() === 0 && $row['converted_student_id'] === null) {
                $kkDoc = $privateDocuments->storeRawContent(
                    $samplePngBinary,
                    "kk-{$app->registration_number}.png",
                    'image/png',
                    'kk',
                    $app,
                    $operator,
                );
                $kkDoc->update([
                    'verification_status' => $row['doc_status'],
                    'verification_notes' => $row['doc_status'] === 'perlu_revisi'
                        ? 'Foto KK terpotong di bagian bawah, harap unggah ulang.'
                        : null,
                ]);

                $aktaDoc = $privateDocuments->storeRawContent(
                    $samplePngBinary,
                    "akta-{$app->registration_number}.png",
                    'image/png',
                    'akta_lahir',
                    $app,
                    $operator,
                );
                $aktaDoc->update(['verification_status' => $row['doc_status'] === 'perlu_revisi' ? 'valid' : $row['doc_status']]);

                $fotoDoc = $privateDocuments->storeRawContent(
                    $samplePngBinary,
                    "pas-foto-{$app->registration_number}.png",
                    'image/png',
                    'pas_foto',
                    $app,
                    $operator,
                );
                $fotoDoc->update(['verification_status' => $row['doc_status'] === 'perlu_revisi' ? 'valid' : $row['doc_status']]);
            }

            // Also ensure seeded Rizky Pratama has a private KK document for testing anti-IDOR ownership
            if ($rizkyStudent && $rizkyStudent->documents()->count() === 0) {
                $privateDocuments->storeRawContent(
                    $samplePngBinary,
                    'kk-rizky-pratama.png',
                    'image/png',
                    'kk',
                    $rizkyStudent,
                    $operator,
                );
            }

            $verificationCode = 'KRS-'.str_replace('-', '', $app->registration_number);
            DocumentVerification::query()->updateOrCreate(
                ['verification_code' => $verificationCode],
                [
                    'document_type' => 'bukti_ppdb',
                    'verifiable_type' => PpdbApplication::class,
                    'verifiable_id' => $app->id,
                    'document_number' => $app->registration_number,
                    'holder_name' => $app->full_name,
                    'holder_identifier_masked' => "{$programs[$row['program']]->name} • {$wave1->name}",
                    'summary_json' => [
                        'Program' => $programs[$row['program']]->name,
                        'Gelombang' => $wave1->name,
                        'Status' => $row['status'],
                    ],
                    'issued_at' => now()->subDays(3),
                    'signer_name' => $institution?->headmaster_name ?? 'Panitia PPDB PKBM',
                    'signer_role' => 'Panitia PPDB '.($institution?->short_name ?? 'Karsa Belajar'),
                    'status' => 'valid',
                ],
            );
        }

        // 8. Sync Document Sequences so newly submitted records never collide
        $year = now()->format('Y');
        DocumentSequence::query()->updateOrCreate(
            ['sequence_key' => "PPDB-{$year}"],
            ['last_number' => 6],
        );
        DocumentSequence::query()->updateOrCreate(
            ['sequence_key' => "TTR-{$year}"],
            ['last_number' => 8],
        );
        foreach ($programs as $prog) {
            $progPart = str_pad((string) $prog->id, 2, '0', STR_PAD_LEFT);
            DocumentSequence::query()->updateOrCreate(
                ['sequence_key' => "NIS-{$year}{$progPart}"],
                ['last_number' => 50],
            );
        }
    }
}

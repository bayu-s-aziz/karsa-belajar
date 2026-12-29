<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\EducationProgram;
use App\Models\ProgramLevel;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicMasterAndPeopleSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->updateOrCreate(
            ['code' => '2026-2027'],
            [
                'name' => 'Tahun Ajaran 2026/2027',
                'starts_on' => '2026-07-13',
                'ends_on' => '2027-06-25',
                'is_active' => true,
            ],
        );

        $programsData = [
            [
                'code' => 'PAKET_A',
                'slug' => 'paket-a-setara-sd',
                'name' => 'Pendidikan Kesetaraan Paket A',
                'equivalency_label' => 'Setara SD / MI',
                'category' => 'kesetaraan',
                'target_age_description' => 'Usia sekolah dasar yang belum menamatkan SD maupun warga dewasa yang membutuhkan ijazah setara SD.',
                'learning_modes_json' => ['tatap_muka', 'tutorial', 'mandiri'],
                'duration_description' => 'Disesuaikan capaian SKK & penempatan fase (Fase A, B, dan C)',
                'total_skk_target' => 204,
                'requirements_json' => [
                    'Fotokopi / pindaian Kartu Keluarga (KK)',
                    'Fotokopi / pindaian Akta Kelahiran atau Surat Keterangan Lahir',
                    'Pas foto terbaru latar belakang merah/biru ukuran 3x4',
                    'Rapor terakhir atau surat pindah (bagi pindahan/putus sekolah)',
                ],
                'curriculum_highlights_json' => [
                    'Literasi membaca, menulis, dan berhitung kontekstual',
                    'Pendidikan Pancasila, IPAS, dan Bahasa Indonesia',
                    'Pemberdayaan karakter serta keterampilan dasar kerajinan & berkebun',
                ],
                'summary' => 'Layanan pendidikan dasar setara SD/MI berijazah resmi negara dengan pendampingan hangat, ramah anak maupun warga belajar dewasa.',
                'body_html' => '<p>Program <strong>Paket A (Setara SD/MI)</strong> dirancang menggunakan Kurikulum Merdeka Pendidikan Kesetaraan yang menekankan fondasi literasi, numerasi, dan penguatan karakter melalui belajar kontekstual.</p><h3>Fleksibilitas Belajar</h3><p>Warga Belajar dapat mengikuti kelas tatap muka di ruang belajar PKBM, tutorial terjadwal bersama Tutor, maupun belajar mandiri dengan modul cetak/digital sesuai kondisi keluarga.</p>',
                'is_active' => true,
                'is_accepting_ppdb' => true,
                'sort_order' => 1,
                'meta_title' => 'Program Paket A Setara SD — PKBM Karsa Belajar Nusantara',
                'meta_description' => 'Informasi pendaftaran, kurikulum SKK, dan jadwal belajar Program Paket A Setara SD di PKBM Karsa Belajar Nusantara.',
                'levels' => [
                    ['PA-FASE-A', 'Tingkatan 1 / Fase A (Setara Kelas I–II)', 'A', 2, 68],
                    ['PA-FASE-B', 'Tingkatan 2 / Fase B (Setara Kelas III–IV)', 'B', 4, 68],
                    ['PA-FASE-C', 'Tingkatan 2 / Fase C (Setara Kelas V–VI)', 'C', 6, 68],
                ],
            ],
            [
                'code' => 'PAKET_B',
                'slug' => 'paket-b-setara-smp',
                'name' => 'Pendidikan Kesetaraan Paket B',
                'equivalency_label' => 'Setara SMP / MTs',
                'category' => 'kesetaraan',
                'target_age_description' => 'Lulusan SD/MI/Paket A atau pindahan SMP/MTs tanpa batasan usia.',
                'learning_modes_json' => ['tatap_muka', 'tutorial', 'mandiri'],
                'duration_description' => '3 Tahun / 6 Semester (atau penempatan lanjutan bagi pindahan)',
                'total_skk_target' => 112,
                'requirements_json' => [
                    'Fotokopi / pindaian Ijazah SD/MI/Paket A yang dilegalisir',
                    'Fotokopi / pindaian Kartu Keluarga (KK) & Akta Lahir',
                    'Fotokopi KTP / KIA (bila telah memiliki)',
                    'Pas foto terbaru 3x4 dan surat pindah/rapor terakhir bila pindahan',
                ],
                'curriculum_highlights_json' => [
                    'Kelompok Mata Pelajaran Umum (Bahasa Indonesia, Matematika, IPA, IPS, Bahasa Inggris)',
                    'Program Pemberdayaan proyek profil pelajar Pancasila',
                    'Keterampilan wajib & pilihan: Literasi Digital dan Pengolahan Pangan',
                ],
                'summary' => 'Program pendidikan menengah pertama setara SMP/MTs yang memadukan penguasaan akademik dengan proyek pemberdayaan dan keterampilan dasar.',
                'body_html' => '<p>Program <strong>Paket B (Setara SMP/MTs)</strong> membekali Warga Belajar dengan kompetensi Fase D sesuai standar nasional pendidikan kesetaraan dan persiapan penuh menghadapi Ujian Pendidikan Kesetaraan (UPK).</p><h3>Keterampilan Terintegrasi</h3><p>Setiap semester, Warga Belajar mempraktikkan keterampilan produktif di laboratorium komputer dan studio praktik PKBM sebagai bagian dari bobot SKK.</p>',
                'is_active' => true,
                'is_accepting_ppdb' => true,
                'sort_order' => 2,
                'meta_title' => 'Program Paket B Setara SMP — PKBM Karsa Belajar Nusantara',
                'meta_description' => 'Pendaftaran Program Kesetaraan Paket B Setara SMP dengan jadwal fleksibel dan kurikulum berbasis SKK.',
                'levels' => [
                    ['PB-FASE-D7', 'Tingkatan 3 / Fase D (Setara Kelas VII)', 'D', 7, 36],
                    ['PB-FASE-D8', 'Tingkatan 4 / Fase D (Setara Kelas VIII)', 'D', 8, 38],
                    ['PB-FASE-D9', 'Tingkatan 4 / Fase D (Setara Kelas IX)', 'D', 9, 38],
                ],
            ],
            [
                'code' => 'PAKET_C',
                'slug' => 'paket-c-setara-sma',
                'name' => 'Pendidikan Kesetaraan Paket C',
                'equivalency_label' => 'Setara SMA / MA',
                'category' => 'kesetaraan',
                'target_age_description' => 'Lulusan SMP/MTs/Paket B, pekerja muda, atlet/seniman, maupun masyarakat dewasa yang ingin melanjutkan kuliah atau karier.',
                'learning_modes_json' => ['tatap_muka', 'tutorial', 'mandiri'],
                'duration_description' => '3 Tahun / 6 Semester (Fase E & Fase F, tersedia kelas akhir pekan & malam)',
                'total_skk_target' => 126,
                'requirements_json' => [
                    'Fotokopi / pindaian Ijazah SMP/MTs/Paket B',
                    'Fotokopi / pindaian Kartu Keluarga (KK) & KTP',
                    'Pas foto terbaru 3x4 berlatar belakang formal',
                    'Rapor SMA/SMK terakhir dan surat mutasi (khusus pindahan/putus sekolah)',
                ],
                'curriculum_highlights_json' => [
                    'Mata Pelajaran Umum & Pilihan (Ekonomi, Sosiologi, Informatika, Matematika Lanjutan)',
                    'Pendampingan persiapan UTBK-SNBT dan seleksi kerja',
                    'Keterampilan vokasional: Desain Grafis, Administrasi Perkantoran & Wirausaha Digital',
                ],
                'summary' => 'Program setara SMA/MA berijazah resmi Kemendikdasmen yang dapat digunakan untuk melanjutkan ke Perguruan Tinggi Negeri/Swasta, CPNS, maupun dunia kerja.',
                'body_html' => '<p>Program <strong>Paket C (Setara SMA/MA)</strong> di PKBM Karsa Belajar Nusantara menjadi pilihan utama bagi pekerja muda dan pembelajar mandiri berkat kelas malam dan tutorial akhir pekan yang terstruktur.</p><h3>Pengakuan Lanjut Studi & Karier</h3><p>Lulusan Paket C memperoleh ijazah resmi bernomor seri nasional serta transkrip capaian SKK yang setara penuh dengan lulusan SMA formal.</p>',
                'is_active' => true,
                'is_accepting_ppdb' => true,
                'sort_order' => 3,
                'meta_title' => 'Program Paket C Setara SMA — PKBM Karsa Belajar Nusantara',
                'meta_description' => 'Program Paket C Setara SMA di Bandung dengan jadwal fleksibel kelas malam/akhir pekan dan ijazah resmi negara.',
                'levels' => [
                    ['PC-FASE-E', 'Tingkatan 5 / Fase E (Setara Kelas X)', 'E', 10, 42],
                    ['PC-FASE-F11', 'Tingkatan 6 / Fase F (Setara Kelas XI)', 'F', 11, 42],
                    ['PC-FASE-F12', 'Tingkatan 6 / Fase F (Setara Kelas XII)', 'F', 12, 42],
                ],
            ],
            [
                'code' => 'KEAKSARAAN',
                'slug' => 'pendidikan-keaksaraan',
                'name' => 'Pendidikan Keaksaraan & Usaha Mandiri',
                'equivalency_label' => 'Keaksaraan Dasar & Lanjutan',
                'category' => 'keaksaraan',
                'target_age_description' => 'Masyarakat usia 15 tahun ke atas yang ingin melancarkan kemampuan membaca, menulis, berhitung, dan literasi usaha harian.',
                'learning_modes_json' => ['tatap_muka', 'tutorial'],
                'duration_description' => '6 Bulan per jenjang (Bebas biaya / didukung layanan masyarakat)',
                'total_skk_target' => 24,
                'requirements_json' => [
                    'Fotokopi KTP atau Kartu Keluarga',
                    'Mengisi formulir pendaftaran sederhana (dibantu petugas PKBM)',
                ],
                'curriculum_highlights_json' => [
                    'Pengenalan aksara, membaca fungsional, dan berhitung transaksi sehari-hari',
                    'Literasi layanan publik, kesehatan keluarga, dan pencatatan usaha kecil',
                    'Pendampingan langsung dalam kelompok belajar kecil berbasis komunitas',
                ],
                'summary' => 'Layanan pemberantasan buta aksara dan peningkatan literasi fungsional yang dekat dengan kehidupan sehari-hari serta pencatatan usaha warga.',
                'body_html' => '<p>Program <strong>Pendidikan Keaksaraan</strong> membantu warga belajar menguasai keterampilan membaca, menulis, dan berhitung praktis menggunakan bahan ajar yang akrab dengan aktivitas sehari-hari seperti label produk, transaksi pasar, dan formulir layanan publik.</p>',
                'is_active' => true,
                'is_accepting_ppdb' => true,
                'sort_order' => 4,
                'meta_title' => 'Pendidikan Keaksaraan & Usaha Mandiri — PKBM Karsa Belajar Nusantara',
                'meta_description' => 'Layanan pendidikan keaksaraan dasar dan usaha mandiri ramah warga di PKBM Karsa Belajar Nusantara.',
                'levels' => [
                    ['KAK-DASAR', 'Keaksaraan Dasar', 'NON_FASE', null, 12],
                    ['KAK-USAHA', 'Keaksaraan Usaha Mandiri', 'NON_FASE', null, 12],
                ],
            ],
            [
                'code' => 'LIFE_SKILLS',
                'slug' => 'kursus-kecakapan-hidup',
                'name' => 'Kursus Kecakapan Hidup (Life Skills)',
                'equivalency_label' => 'Sertifikat Keterampilan PKBM',
                'category' => 'kursus_keterampilan',
                'target_age_description' => 'Warga Belajar aktif, alumni kesetaraan, dan masyarakat umum usia produktif.',
                'learning_modes_json' => ['tatap_muka', 'tutorial'],
                'duration_description' => '3 Bulan intensif (80% praktik studio/lab + portofolio karya)',
                'total_skk_target' => 18,
                'requirements_json' => [
                    'Fotokopi KTP / KIA atau Kartu Pelajar',
                    'Memilih satu bidang peminatan: Desain Grafis UMKM, Tata Boga Wirausaha, atau Administrasi Perkantoran',
                ],
                'curriculum_highlights_json' => [
                    'Kelas Desain Grafis & Pemasaran Digital untuk UMKM',
                    'Kelas Tata Boga & Pengemasan Produk Pangan Higienis',
                    'Kelas Administrasi Perkantoran & Pengolah Angka Praktis',
                ],
                'summary' => 'Pelatihan keterampilan terapan siap kerja dan siap wirausaha yang dibimbing langsung oleh instruktur praktisi di studio praktik PKBM.',
                'body_html' => '<p>Program <strong>Kursus Kecakapan Hidup</strong> dirancang agar peserta tidak sekadar memahami teori, tetapi pulang membawa portofolio nyata, perhitungan usaha, dan sertifikat kompetensi keterampilan yang terverifikasi QR Code.</p>',
                'is_active' => true,
                'is_accepting_ppdb' => true,
                'sort_order' => 5,
                'meta_title' => 'Kursus Kecakapan Hidup (Life Skills) — PKBM Karsa Belajar Nusantara',
                'meta_description' => 'Pelatihan desain grafis, tata boga wirausaha, dan administrasi perkantoran di PKBM Karsa Belajar Nusantara.',
                'levels' => [
                    ['LS-TERAPAN', 'Kelas Keterampilan Terapan', 'NON_FASE', null, 18],
                ],
            ],
        ];

        $programModels = [];
        $levelModels = [];

        foreach ($programsData as $item) {
            $levels = $item['levels'];
            unset($item['levels']);

            $program = EducationProgram::query()->updateOrCreate(
                ['code' => $item['code']],
                $item,
            );
            $programModels[$item['code']] = $program;

            foreach ($levels as [$levelCode, $levelName, $phaseCode, $gradeEq, $minSkk]) {
                $levelModels[$levelCode] = ProgramLevel::query()->updateOrCreate(
                    ['code' => $levelCode],
                    [
                        'education_program_id' => $program->id,
                        'name' => $levelName,
                        'phase_code' => $phaseCode,
                        'grade_equivalent' => $gradeEq,
                        'min_skk_required' => $minSkk,
                    ],
                );
            }
        }

        $tutorUser = User::query()->where('username', 'tutor.budi')->first();

        $tutorsData = [
            [
                'user_id' => $tutorUser?->id,
                'employee_number' => 'TTR-2019-001',
                'nuptk' => '4538767668130122',
                'nik' => '3273021405890001',
                'full_name' => 'Budi Santoso',
                'front_title' => null,
                'back_title' => 'S.Pd.',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => '1989-05-14',
                'phone' => '081220010006',
                'email' => 'tutor@karsabelajar.id',
                'address' => 'Jl. Dipatiukur Gg. Bahagia No. 12, Kota Bandung',
                'highest_education' => 'S1',
                'major' => 'Pendidikan Matematika',
                'university' => 'Universitas Pendidikan Indonesia',
                'is_certified' => true,
                'certification_number' => 'SERDIK-2022-04819',
                'specialization' => 'Matematika & Numerasi Kesetaraan (Paket B & C)',
                'employment_status' => 'tetap_yayasan',
                'honorarium_rate_per_hour' => 85000.00,
                'joined_at' => '2019-07-01',
                'is_active' => true,
                'show_on_public_web' => true,
                'public_bio' => 'Pengampu Matematika Terapan dan Wali Rombel Paket C dengan pengalaman 7 tahun mendampingi Warga Belajar usia kerja.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2019-002',
                'nuptk' => '6841768669230194',
                'nik' => '3273055209900002',
                'full_name' => 'Siti Nurhaliza Rahmawati',
                'front_title' => null,
                'back_title' => 'M.Pd.',
                'gender' => 'P',
                'birth_place' => 'Garut',
                'birth_date' => '1990-09-12',
                'phone' => '081220010102',
                'email' => 'siti.rahmawati@karsabelajar.id',
                'address' => 'Jl. Tubagus Ismail No. 27, Kota Bandung',
                'highest_education' => 'S2',
                'major' => 'Pendidikan Bahasa Indonesia',
                'university' => 'Universitas Pendidikan Indonesia',
                'is_certified' => true,
                'certification_number' => 'SERDIK-2023-01928',
                'specialization' => 'Bahasa Indonesia, Literasi & Koordinator TBM',
                'employment_status' => 'tetap_yayasan',
                'honorarium_rate_per_hour' => 90000.00,
                'joined_at' => '2019-08-10',
                'is_active' => true,
                'show_on_public_web' => true,
                'public_bio' => 'Aktif mengembangkan modul bacaan kontekstual bagi program Keaksaraan dan mengoordinasikan Taman Bacaan Masyarakat Karsa Aksara.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2020-003',
                'nuptk' => '2150770671130088',
                'nik' => '3273081803920003',
                'full_name' => 'Dedi Kusuma',
                'front_title' => null,
                'back_title' => 'S.Pd.',
                'gender' => 'L',
                'birth_place' => 'Cimahi',
                'birth_date' => '1992-03-18',
                'phone' => '081220010103',
                'email' => 'dedi.kusuma@karsabelajar.id',
                'address' => 'Jl. Sukajadi No. 88, Kota Bandung',
                'highest_education' => 'S1',
                'major' => 'Pendidikan Guru Sekolah Dasar',
                'university' => 'Universitas Pendidikan Indonesia',
                'is_certified' => true,
                'certification_number' => 'SERDIK-2024-03112',
                'specialization' => 'Pendamping Paket A & Pendidikan Keaksaraan',
                'employment_status' => 'tetap_yayasan',
                'honorarium_rate_per_hour' => 80000.00,
                'joined_at' => '2020-01-15',
                'is_active' => true,
                'show_on_public_web' => true,
                'public_bio' => 'Spesialis pendekatan belajar ramah anak dan literasi dasar untuk Warga Belajar Paket A dan Keaksaraan.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2021-004',
                'nuptk' => '8435771672230051',
                'nik' => '3273096507930004',
                'full_name' => 'Ratna Dewi Lestari',
                'front_title' => null,
                'back_title' => 'S.Pd.',
                'gender' => 'P',
                'birth_place' => 'Sumedang',
                'birth_date' => '1993-07-25',
                'phone' => '081220010104',
                'email' => 'ratna.dewi@karsabelajar.id',
                'address' => 'Jl. Antapani Lama No. 19, Kota Bandung',
                'highest_education' => 'S1',
                'major' => 'Pendidikan Bahasa Inggris',
                'university' => 'Universitas Padjadjaran',
                'is_certified' => false,
                'certification_number' => null,
                'specialization' => 'Bahasa Inggris Komunikasi (Paket B & Paket C)',
                'employment_status' => 'honorer',
                'honorarium_rate_per_hour' => 75000.00,
                'joined_at' => '2021-07-12',
                'is_active' => true,
                'show_on_public_web' => true,
                'public_bio' => 'Membimbing Warga Belajar membangun keberanian berbahasa Inggris praktis untuk kebutuhan dunia kerja dan wawancara.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2022-005',
                'nuptk' => null,
                'nik' => '3273110911910005',
                'full_name' => 'Arif Budiman',
                'front_title' => null,
                'back_title' => 'S.Ds.',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => '1991-11-09',
                'phone' => '081220010105',
                'email' => 'arif.budiman@karsabelajar.id',
                'address' => 'Jl. Pahlawan No. 51, Kota Bandung',
                'highest_education' => 'S1',
                'major' => 'Desain Komunikasi Visual',
                'university' => 'Institut Teknologi Nasional Bandung',
                'is_certified' => false,
                'certification_number' => null,
                'specialization' => 'Instruktur Desain Grafis, TIK & Pemasaran Digital',
                'employment_status' => 'mitra_instruktur',
                'honorarium_rate_per_hour' => 95000.00,
                'joined_at' => '2022-02-01',
                'is_active' => true,
                'show_on_public_web' => true,
                'public_bio' => 'Praktisi kreatif yang mendampingi kelas keterampilan desain kemasan produk dan katalog digital bagi Warga Belajar dan UMKM.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2023-006',
                'nuptk' => null,
                'nik' => '3273124404880006',
                'full_name' => 'Sri Wahyuni',
                'front_title' => null,
                'back_title' => 'A.Md.Par.',
                'gender' => 'P',
                'birth_place' => 'Tasikmalaya',
                'birth_date' => '1988-04-04',
                'phone' => '081220010106',
                'email' => 'sri.wahyuni@karsabelajar.id',
                'address' => 'Jl. Bojongsoang Raya No. 30, Bandung',
                'highest_education' => 'D3',
                'major' => 'Tata Boga & Manajemen Kuliner',
                'university' => 'Politeknik Pariwisata NHI Bandung',
                'is_certified' => true,
                'certification_number' => 'BNSP-KUL-2023-881',
                'specialization' => 'Instruktur Tata Boga & Kewirausahaan Pangan',
                'employment_status' => 'mitra_instruktur',
                'honorarium_rate_per_hour' => 90000.00,
                'joined_at' => '2023-01-10',
                'is_active' => true,
                'show_on_public_web' => true,
                'public_bio' => 'Instruktur bersertifikasi BNSP untuk pelatihan olahan pangan higienis, keamanan pangan, dan perhitungan modal usaha.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2024-007',
                'nuptk' => null,
                'nik' => '3273142008940007',
                'full_name' => 'Fauzan Ramadhan',
                'front_title' => null,
                'back_title' => 'S.E.',
                'gender' => 'L',
                'birth_place' => 'Bandung',
                'birth_date' => '1994-08-20',
                'phone' => '081220010107',
                'email' => 'fauzan.ramadhan@karsabelajar.id',
                'address' => 'Jl. Buah Batu No. 114, Kota Bandung',
                'highest_education' => 'S1',
                'major' => 'Ilmu Ekonomi',
                'university' => 'Universitas Padjadjaran',
                'is_certified' => false,
                'certification_number' => null,
                'specialization' => 'Ekonomi & Sosiologi Paket C (Tutor Internal)',
                'employment_status' => 'honorer',
                'honorarium_rate_per_hour' => 75000.00,
                'joined_at' => '2024-07-08',
                'is_active' => true,
                'show_on_public_web' => false,
                'public_bio' => 'Tutor pendamping internal yang tidak ditampilkan di direktori publik.',
            ],
            [
                'user_id' => null,
                'employee_number' => 'TTR-2025-008',
                'nuptk' => null,
                'nik' => '3273155912950008',
                'full_name' => 'Lina Marlina',
                'front_title' => null,
                'back_title' => 'S.Pd.',
                'gender' => 'P',
                'birth_place' => 'Cianjur',
                'birth_date' => '1995-12-19',
                'phone' => '081220010108',
                'email' => 'lina.marlina@karsabelajar.id',
                'address' => 'Jl. Cigadung Selatan No. 9, Kota Bandung',
                'highest_education' => 'S1',
                'major' => 'Pendidikan IPA',
                'university' => 'Universitas Pendidikan Indonesia',
                'is_certified' => false,
                'certification_number' => null,
                'specialization' => 'IPA Terpadu Paket B (Tutor Internal)',
                'employment_status' => 'honorer',
                'honorarium_rate_per_hour' => 75000.00,
                'joined_at' => '2025-01-06',
                'is_active' => true,
                'show_on_public_web' => false,
                'public_bio' => 'Tutor pendamping laboratorium IPA internal.',
            ],
        ];

        foreach ($tutorsData as $tutorItem) {
            Tutor::query()->updateOrCreate(
                ['employee_number' => $tutorItem['employee_number']],
                $tutorItem,
            );
        }

        // Seed 36 Active Warga Belajar across all 5 programs + 18 Alumni (status = lulus)
        $wbUser = User::query()->where('username', '202603001')->first();
        $waliUser = User::query()->where('username', 'wali.rahmat')->first();

        $activeDistribution = [
            ['PAKET_A', 'PA-FASE-C', 5, 'tatap_muka'],
            ['PAKET_B', 'PB-FASE-D8', 9, 'tutorial'],
            ['PAKET_C', 'PC-FASE-E', 14, 'tutorial'],
            ['KEAKSARAAN', 'KAK-USAHA', 4, 'tatap_muka'],
            ['LIFE_SKILLS', 'LS-TERAPAN', 4, 'tatap_muka'],
        ];

        $sampleNames = [
            'Rizky Pratama', 'Siti Aisyah', 'Muhammad Ilham', 'Putri Rahayu', 'Ahmad Fauzi',
            'Nabila Putri', 'Bagas Saputra', 'Dewi Sartika', 'Yoga Pradana', 'Fitri Handayani',
            'Dimas Kurniawan', 'Indah Permata', 'Reza Mahendra', 'Ayu Lestari', 'Taufik Hidayat',
            'Wulan Dari', 'Hendra Gunawan', 'Maya Puspita', 'Faisal Akbar', 'Rani Oktaviani',
            'Galih Permana', 'Salsa Azzahra', 'Rendi Firmansyah', 'Intan Cahyani', 'Irwan Maulana',
            'Tiara Kusuma', 'Bayu Nugraha', 'Nisa Amelia', 'Agung Wibowo', 'Citra Kirana',
            'Dian Pratama', 'Sari Rahmawati', 'Eko Prasetyo', 'Laila Nurjanah', 'Asep Sunandar',
            'Yuni Kartika',
        ];

        $idx = 0;
        foreach ($activeDistribution as [$progCode, $lvlCode, $count, $defaultMode]) {
            for ($i = 0; $i < $count; $i++) {
                $name = $sampleNames[$idx];
                $num = $idx + 1;
                $nis = sprintf('2026%02d%03d', $programModels[$progCode]->id, $num);

                if ($idx === 0) {
                    $nis = '202603001';
                    $name = 'Rizky Pratama';
                    $progCodeUse = 'PAKET_C';
                    $lvlCodeUse = 'PC-FASE-E';
                } elseif ($idx === 1) {
                    $nis = '202602002';
                    $name = 'Siti Aisyah';
                    $progCodeUse = 'PAKET_B';
                    $lvlCodeUse = 'PB-FASE-D8';
                } else {
                    $progCodeUse = $progCode;
                    $lvlCodeUse = $lvlCode;
                }

                $student = Student::query()->updateOrCreate(
                    ['nis_local' => $nis],
                    [
                        'user_id' => $idx === 0 ? $wbUser?->id : null,
                        'nisn' => sprintf('00984%05d', $num),
                        'nik' => sprintf('3273010101%06d', 100000 + $num),
                        'kk_number' => sprintf('3273010102%06d', 100000 + $num),
                        'full_name' => $name,
                        'gender' => $num % 2 === 0 ? 'P' : 'L',
                        'birth_place' => 'Bandung',
                        'birth_date' => now()->subYears(16 + ($num % 12))->subDays($num * 7)->toDateString(),
                        'religion' => 'Islam',
                        'marital_status' => $num % 5 === 0 ? 'kawin' : 'belum_kawin',
                        'occupation' => $num % 3 === 0 ? 'Karyawan Swasta / Pekerja Lepas' : 'Warga Belajar',
                        'phone' => sprintf('0813200%05d', $num),
                        'email' => $idx === 0 ? 'wb@karsabelajar.id' : null,
                        'address' => "Jl. Sadang Serang Blok {$num}, Coblong",
                        'village' => 'Sadang Serang',
                        'district' => 'Coblong',
                        'city' => 'Kota Bandung',
                        'province' => 'Jawa Barat',
                        'postal_code' => '40133',
                        'education_program_id' => $programModels[$progCodeUse]->id,
                        'current_program_level_id' => $levelModels[$lvlCodeUse]->id,
                        'enrolled_academic_year_id' => $academicYear->id,
                        'entry_date' => '2026-07-15',
                        'entry_type' => $num % 4 === 0 ? 'pindahan' : 'baru',
                        'preferred_learning_mode' => $defaultMode,
                        'dapodik_sync_status' => 'lengkap',
                        'status' => 'aktif',
                    ],
                );

                if ($idx === 1 && $waliUser) {
                    StudentGuardian::query()->updateOrCreate(
                        ['student_id' => $student->id, 'user_id' => $waliUser->id],
                        [
                            'relationship' => 'ayah',
                            'full_name' => 'Rahmat Hidayat',
                            'nik' => '3273011504780099',
                            'phone' => '081220010008',
                            'occupation' => 'Wiraswasta Bengkel Motor',
                            'is_primary_contact' => true,
                        ],
                    );
                }

                $idx++;
            }
        }

        // Seed 18 Alumni (status = lulus)
        $alumniDist = [
            ['PAKET_A', 'PA-FASE-C', 3],
            ['PAKET_B', 'PB-FASE-D9', 5],
            ['PAKET_C', 'PC-FASE-F12', 10],
        ];

        $alumniCounter = 1;
        foreach ($alumniDist as [$progCode, $lvlCode, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $nis = sprintf('2024%02d%03d', $programModels[$progCode]->id, $alumniCounter);
                Student::query()->updateOrCreate(
                    ['nis_local' => $nis],
                    [
                        'nisn' => sprintf('00642%05d', $alumniCounter),
                        'nik' => sprintf('3273090202%06d', 200000 + $alumniCounter),
                        'full_name' => "Alumni Kesetaraan {$alumniCounter}",
                        'gender' => $alumniCounter % 2 === 0 ? 'P' : 'L',
                        'birth_place' => 'Bandung',
                        'birth_date' => now()->subYears(20 + ($alumniCounter % 8))->toDateString(),
                        'religion' => 'Islam',
                        'address' => 'Kota Bandung, Jawa Barat',
                        'city' => 'Kota Bandung',
                        'province' => 'Jawa Barat',
                        'education_program_id' => $programModels[$progCode]->id,
                        'current_program_level_id' => $levelModels[$lvlCode]->id,
                        'enrolled_academic_year_id' => $academicYear->id,
                        'entry_date' => '2024-07-15',
                        'entry_type' => 'baru',
                        'preferred_learning_mode' => 'tutorial',
                        'dapodik_sync_status' => 'lengkap',
                        'status' => 'lulus',
                        'graduation_date' => '2026-05-12',
                        'diploma_serial_number' => sprintf('DN-02/PC/2026/%04d', $alumniCounter),
                    ],
                );
                $alumniCounter++;
            }
        }
    }
}

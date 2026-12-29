<?php

namespace Database\Seeders;

use App\Actions\Alumni\SaveAlumniTracerAction;
use App\Actions\Letters\IssueOfficialLetterAction;
use App\Models\AcademicYear;
use App\Models\DocumentSequence;
use App\Models\DocumentVerification;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;

class LettersAlumniAndTracerSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->where('code', '2026-2027')->firstOrFail();
        $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
        $stafTu = User::query()->where('username', 'staf.tu')->firstOrFail();
        $operator = User::query()->where('username', 'operator.dapodik')->firstOrFail();
        $wbRizky = User::query()->where('username', '202603001')->firstOrFail();
        $waliRahmat = User::query()->where('username', 'wali.rahmat')->firstOrFail();

        $rizky = Student::query()->where('nis_local', '202603001')->firstOrFail();
        $siti = Student::query()->where('nis_local', '202602002')->firstOrFail();
        $tutorBudi = Tutor::query()->whereHas('user', fn ($q) => $q->where('username', 'tutor.budi'))->firstOrFail();

        $issueLetter = app(IssueOfficialLetterAction::class);
        $saveTracer = app(SaveAlumniTracerAction::class);

        // 1. Terbitkan 4 surat resmi awal jika belum ada (deterministic QR KRS-SRT20260001)
        if (! DocumentVerification::query()->where('verification_code', 'KRS-SRT20260001')->exists()) {
            $rizkyLetter = $issueLetter->execute([
                'letter_type' => 'aktif_belajar',
                'academic_year_id' => $academicYear->id,
                'recipient_student_id' => $rizky->id,
                'subject' => 'Surat Keterangan Aktif Belajar — Rizky Pratama',
                'purpose' => 'Persyaratan pendaftaran Program Indonesia Pintar (PIP) & Beasiswa Daerah',
                'destination_institution' => 'Dinas Pendidikan & Kebudayaan Kota Yogyakarta',
                'body_notes' => 'Yang bersangkutan aktif mengikuti sesi Tatap Muka, Tutorial, dan Mandiri dengan kehadiran baik pada Semester Ganjil 2026/2027.',
                'issued_date' => '2026-10-12',
            ], $stafTu);

            $issueLetter->execute([
                'letter_type' => 'tugas_tutor',
                'academic_year_id' => $academicYear->id,
                'recipient_tutor_id' => $tutorBudi->id,
                'subject' => 'Surat Tugas Pendidik & Wali Rombel Paket C Semester Ganjil 2026/2027',
                'purpose' => 'Penugasan resmi pengampu mata pelajaran Matematika & Wali Rombel Paket C Fase E',
                'event_or_effective_date' => '2026-07-15',
                'event_time_or_duration' => 'Semester Ganjil TA 2026/2027',
                'event_location' => 'PKBM Karsa Belajar — Ruang Kelas & Tutorial',
                'body_notes' => 'Melaksanakan pendampingan belajar 3 modus, pencatatan jurnal pertemuan, dan penilaian SKK sesuai Kurikulum Merdeka Pendidikan Kesetaraan.',
                'issued_date' => '2026-07-15',
            ], $ketua);

            $issueLetter->execute([
                'letter_type' => 'undangan_resmi',
                'academic_year_id' => $academicYear->id,
                'recipient_name' => 'Bapak/Ibu Orang Tua, Wali Warga Belajar & Komite PKBM',
                'recipient_subtitle' => 'Seluruh Rombel Paket A, Paket B, dan Paket C',
                'subject' => 'Undangan Rapat Sosialisasi e-Rapor Kesetaraan & Persiapan UPK 2026/2027',
                'purpose' => 'Sosialisasi standar ketuntasan SKK, transparansi dana BOP, dan jadwal UPK',
                'event_or_effective_date' => '2026-11-14',
                'event_time_or_duration' => '09.00 – 11.30 WIB',
                'event_location' => 'Aula Utama PKBM Karsa Belajar',
                'body_notes' => 'Mohon hadir tepat waktu dengan membawa buku kendali kehadiran Warga Belajar.',
                'issued_date' => '2026-10-18',
            ], $ketua);

            $issueLetter->execute([
                'letter_type' => 'aktif_belajar',
                'academic_year_id' => $academicYear->id,
                'recipient_student_id' => $siti->id,
                'subject' => 'Surat Keterangan Aktif Belajar — Siti Aisyah',
                'purpose' => 'Pengurusan administrasi kepesertaan perpustakaan daerah & kegiatan literasi',
                'destination_institution' => 'Dinas Perpustakaan dan Arsip Daerah',
                'issued_date' => '2026-10-20',
            ], $stafTu);

            // 2. Pengajuan Surat Mandiri dari portal /belajar (1 sudah disetujui & terhubung, 1 masih menunggu verifikasi)
            LetterRequest::query()->updateOrCreate(
                ['request_code' => 'LP-2026-0001'],
                [
                    'student_id' => $rizky->id,
                    'requested_by' => $wbRizky->id,
                    'letter_type' => 'aktif_belajar',
                    'purpose' => 'Persyaratan pendaftaran Program Indonesia Pintar (PIP) & Beasiswa Daerah',
                    'destination_institution' => 'Dinas Pendidikan & Kebudayaan Kota Yogyakarta',
                    'notes' => 'Mohon diterbitkan surat keterangan aktif belajar beserta kode QR verifikasi.',
                    'status' => 'disetujui',
                    'official_letter_id' => $rizkyLetter->id,
                    'reviewed_by' => $stafTu->id,
                    'reviewed_at' => '2026-10-12 10:30:00',
                    'review_notes' => 'Disetujui. Dokumen PDF resmi sudah tersedia untuk diunduh langsung.',
                ],
            );

            LetterRequest::query()->updateOrCreate(
                ['request_code' => 'LP-2026-0002'],
                [
                    'student_id' => $siti->id,
                    'requested_by' => $waliRahmat->id,
                    'letter_type' => 'aktif_belajar',
                    'purpose' => 'Surat keterangan aktif untuk pendaftaran lomba keterampilan tata boga remaja',
                    'destination_institution' => 'Sanggar Kegiatan Belajar (SKB) Kota Yogyakarta',
                    'notes' => 'Dibutuhkan sebelum akhir bulan ini.',
                    'status' => 'diajukan',
                ],
            );

            DocumentSequence::query()->updateOrCreate(
                ['sequence_key' => 'LP-2026'],
                ['last_number' => 2],
            );
        }

        // 3. Seed Tracer Study untuk Alumni Lulusan (maksimal 12 alumni realistis lintas kategori + 2 testimoni terkurasi)
        $tracerTemplates = [
            [
                'activity_status' => 'lanjut_pendidikan',
                'destination_institution' => 'Universitas Terbuka UPBJJ Yogyakarta',
                'position_or_major' => 'S1 Ilmu Manajemen',
                'city' => 'Yogyakarta',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => 'kurang_2jt',
                'testimonial_quote' => 'Jadwal tutorial akhir pekan dan modul digital di PKBM Karsa Belajar membuat saya bisa bekerja paruh waktu sambil menyelesaikan Paket C hingga akhirnya diterima kuliah di Universitas Terbuka.',
                'publish_to_website' => true,
            ],
            [
                'activity_status' => 'wirausaha',
                'destination_institution' => 'Dapur Kue & Katering Sehat Karsa',
                'position_or_major' => 'Pemilik Usaha Mikro Kuliner',
                'city' => 'Sleman',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => '4jt_7jt',
                'testimonial_quote' => 'Kelas praktik pemberdayaan dan keterampilan kewirausahaan di Karsa Belajar langsung saya terapkan untuk membangun usaha katering rumahan dengan pembukuan rapi.',
                'publish_to_website' => true,
            ],
            [
                'activity_status' => 'bekerja',
                'destination_institution' => 'PT Nusantara Logistik Mandiri',
                'position_or_major' => 'Staf Administrasi Gudang',
                'city' => 'Bantul',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => '2jt_4jt',
                'testimonial_quote' => 'Ijazah Paket C berstatus akreditasi A dan pelatihan komputer perkantoran sangat membantu saya lolos seleksi karyawan tetap.',
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'bekerja',
                'destination_institution' => 'Koperasi Konsumen Sejahtera Bersama',
                'position_or_major' => 'Kasir & Layanan Anggota',
                'city' => 'Yogyakarta',
                'skill_relevance' => 'relevan',
                'income_bracket' => '2jt_4jt',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'wirausaha',
                'destination_institution' => 'Jahit & Konveksi Seragam Karya Muda',
                'position_or_major' => 'Pengelola Produksi & Pemasaran',
                'city' => 'Kulon Progo',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => '4jt_7jt',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'lanjut_pendidikan',
                'destination_institution' => 'Politeknik Negeri & Program Vokasi',
                'position_or_major' => 'D3 Teknologi Informasi Terapan',
                'city' => 'Sleman',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => 'belum_berpenghasilan',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'bekerja',
                'destination_institution' => 'CV Grafika Nusantara',
                'position_or_major' => 'Operator Desain & Percetakan Digital',
                'city' => 'Yogyakarta',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => '2jt_4jt',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'wirausaha',
                'destination_institution' => 'Kedai Kopi & Literasi Tepi Sawah',
                'position_or_major' => 'Barista & Pendiri',
                'city' => 'Bantul',
                'skill_relevance' => 'relevan',
                'income_bracket' => '2jt_4jt',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'bekerja',
                'destination_institution' => 'Hotel Griya Heritage',
                'position_or_major' => 'Staf Tata Graha & Pelayanan Tamu',
                'city' => 'Yogyakarta',
                'skill_relevance' => 'relevan',
                'income_bracket' => '2jt_4jt',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'lanjut_pendidikan',
                'destination_institution' => 'PKBM Karsa Belajar — Program Paket C',
                'position_or_major' => 'Melanjutkan Paket B ke Paket C',
                'city' => 'Yogyakarta',
                'skill_relevance' => 'sangat_relevan',
                'income_bracket' => 'belum_berpenghasilan',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'mencari_kerja',
                'destination_institution' => 'Balai Latihan Kerja (BLK) Daerah',
                'position_or_major' => 'Peserta Sertifikasi Teknisi Komputer',
                'city' => 'Sleman',
                'skill_relevance' => 'cukup_relevan',
                'income_bracket' => 'belum_berpenghasilan',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
            [
                'activity_status' => 'lainnya',
                'destination_institution' => 'Kader Posyandu & Penggerak TBM Kampung',
                'position_or_major' => 'Relawan Literasi Masyarakat',
                'city' => 'Yogyakarta',
                'skill_relevance' => 'relevan',
                'income_bracket' => 'kurang_2jt',
                'testimonial_quote' => null,
                'publish_to_website' => false,
            ],
        ];

        $alumniStudents = Student::query()
            ->where('status', 'lulus')
            ->orderByDesc('graduation_date')
            ->orderBy('id')
            ->limit(count($tracerTemplates))
            ->get();

        foreach ($alumniStudents as $idx => $alumnus) {
            $tpl = $tracerTemplates[$idx];
            $saveTracer->execute($alumnus, [
                'graduation_year' => $alumnus->graduation_date ? (int) $alumnus->graduation_date->format('Y') : 2026,
                'activity_status' => $tpl['activity_status'],
                'destination_institution' => $tpl['destination_institution'],
                'position_or_major' => $tpl['position_or_major'],
                'city' => $tpl['city'],
                'skill_relevance' => $tpl['skill_relevance'],
                'income_bracket' => $tpl['income_bracket'],
                'contact_phone' => $alumnus->phone ?? '0812290001'.str_pad((string) ($idx + 10), 2, '0', STR_PAD_LEFT),
                'testimonial_quote' => $tpl['testimonial_quote'],
                'publish_to_website' => $tpl['publish_to_website'],
            ], $operator, allowWebsiteCuration: true);
        }

        // 4. Tandai 3 WB aktif non-demo untuk kesiapan Dapodik yang realistis (tidak palsu 100%)
        $nonDemoActive = Student::query()
            ->where('status', 'aktif')
            ->whereNotIn('nis_local', ['202603001', '202602002'])
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        foreach ($nonDemoActive as $i => $st) {
            $st->update([
                'dapodik_sync_status' => $i < 2 ? 'perlu_pemutakhiran' : 'belum_sinkron',
            ]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\DocumentVerification;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\InstitutionProfile;
use App\Models\TbmCollection;
use App\Models\User;
use App\Services\PrivateDocumentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class InstitutionAndFacilitySeeder extends Seeder
{
    public function run(): void
    {
        $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
        $tutorUser = User::query()->where('username', 'tutor.budi')->firstOrFail();
        $tuUser = User::query()->where('username', 'staf.tu')->firstOrFail();

        $logoPath = 'institution/logo-karsa-belajar.png';
        Storage::disk('public')->put($logoPath, $this->generateLogoPng());

        $heroPath = 'institution/hero-pkbm-karsa-belajar.png';
        Storage::disk('public')->put($heroPath, $this->generateBannerPng(
            'PKBM KARSA BELAJAR NUSANTARA',
            'Pendidikan Kesetaraan, Keaksaraan & Kecakapan Hidup',
            [20, 83, 61],
            [184, 93, 25],
        ));

        $profile = InstitutionProfile::query()->updateOrCreate(
            ['npsn' => 'P9984721'],
            [
                'name' => 'PKBM Karsa Belajar Nusantara',
                'short_name' => 'Karsa Belajar',
                'tagline' => 'Ruang Belajar Setara, Fleksibel, dan Memberdayakan untuk Masyarakat Sepanjang Hayat',
                'sk_pendirian_number' => '421.9/1482-Disdik/2018',
                'sk_pendirian_date' => '2018-06-14',
                'operational_permit_number' => '421.10/087/DPMPTSP/2024',
                'operational_permit_valid_until' => '2029-06-14',
                'accreditation_grade' => 'A',
                'accreditation_sk_number' => '1347/BAN-PDM/SK/2024',
                'accreditation_valid_until' => '2029-12-31',
                'headmaster_name' => 'Drs. Hendra Wijaya, M.Pd.',
                'headmaster_nip_nuptk' => '7946756658200012',
                'treasurer_name' => 'Dewi Anggraeni, S.E.',
                'operator_name' => 'Rina Kartikasari, S.Kom.',
                'history_html' => '<p><strong>PKBM Karsa Belajar Nusantara</strong> berdiri pada tahun 2018 di Kota Bandung sebagai inisiatif pendidik dan pegiat literasi masyarakat untuk memastikan setiap warga—baik remaja putus sekolah, pekerja muda, ibu rumah tangga, maupun warga dewasa—memiliki akses pendidikan yang bermutu, diakui negara, dan relevan dengan dunia kerja.</p><p>Hingga tahun ajaran 2026/2027, lembaga kami mengintegrasikan Kurikulum Merdeka Kesetaraan berbasis Satuan Kredit Kompetensi (SKK), layanan Taman Bacaan Masyarakat (TBM), serta kelas keterampilan praktis seperti desain grafis, kuliner wirausaha, dan literasi keuangan keluarga.</p>',
                'vision_text' => 'Mewujudkan Pusat Kegiatan Belajar Masyarakat yang unggul, inklusif, dan adaptif dalam melahirkan lulusan kesetaraan yang berkarakter, cakap literasi, serta mandiri secara ekonomi.',
                'missions_json' => [
                    'Menyelenggarakan Pendidikan Kesetaraan Paket A, Paket B, dan Paket C berbasis Kurikulum Merdeka dengan jadwal fleksibel (Tatap Muka, Tutorial, dan Mandiri).',
                    'Memperluas layanan Pendidikan Keaksaraan fungsional dan budaya membaca melalui Taman Bacaan Masyarakat (TBM).',
                    'Mengintegrasikan keterampilan kecakapan hidup (life skills) dan kewirausahaan yang selaras dengan kebutuhan kerja lokal.',
                    'Menjamin tata kelola administrasi akademik, pelaporan Dapodik, dan pengelolaan dana BOP Kesetaraan yang akuntabel serta transparan.',
                ],
                'address' => 'Jl. Cikutra Barat No. 48, RT 04 / RW 07',
                'village' => 'Sadang Serang',
                'district' => 'Coblong',
                'city' => 'Kota Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40133',
                'latitude' => -6.8924100,
                'longitude' => 107.6283400,
                'map_embed_url' => 'https://www.openstreetmap.org/export/embed.html?bbox=107.6210%2C-6.8970%2C107.6350%2C-6.8880&layer=mapnik',
                'phone' => '(022) 2514820',
                'whatsapp_number' => '6281220010001',
                'email' => 'sekretariat@karsabelajar.id',
                'service_hours' => 'Senin–Sabtu, pukul 08.00–17.00 WIB (Kelas Tutorial Malam hingga 20.30 WIB)',
                'social_links_json' => [
                    'instagram' => 'https://instagram.com/karsabelajarnusantara',
                    'youtube' => 'https://youtube.com/@karsabelajarnusantara',
                ],
                'letterhead_institution_parent' => 'YAYASAN KARSA AKSARA NUSANTARA',
                'letterhead_subtitle' => 'PUSAT KEGIATAN BELAJAR MASYARAKAT (PKBM) TERAKREDITASI A',
                'letterhead_footer_text' => 'PKBM Karsa Belajar Nusantara — Terdaftar Resmi pada Dapodik Kemendikdasmen (NPSN P9984721).',
                'logo_public_path' => $logoPath,
                'hero_title' => 'Pendidikan Kesetaraan Bermutu, Terjadwal Fleksibel untuk Masa Depan Anda',
                'hero_subtitle' => 'PKBM Karsa Belajar Nusantara menghadirkan layanan Paket A, Paket B, Paket C, Pendidikan Keaksaraan, Kursus Kecakapan Hidup, dan Taman Bacaan Masyarakat dengan pengakuan ijazah resmi negara.',
                'hero_banner_public_path' => $heroPath,
                'ppdb_is_open' => true,
                'ppdb_active_wave_label' => 'Gelombang 1 — Tahun Ajaran 2026/2027',
                'ppdb_period_label' => '15 Desember 2026 s.d. 30 Juni 2027',
                'ppdb_information_html' => '<p>Pendaftaran Warga Belajar baru maupun pindahan terbuka bagi seluruh masyarakat tanpa batasan usia untuk Paket A, Paket B, Paket C, Pendidikan Keaksaraan, serta Kursus Keterampilan. Tersedia program <strong>pembebasan biaya penuh (subsidi BOP Kesetaraan)</strong> bagi Warga Belajar kategori yatim, dhuafa, dan penerima bantuan sosial setelah verifikasi berkas.</p>',
                'seo_default_title' => 'PKBM Karsa Belajar Nusantara — Pendidikan Kesetaraan Paket A, B, C & TBM',
                'seo_default_description' => 'Pusat Kegiatan Belajar Masyarakat (PKBM) Terakreditasi A di Kota Bandung. Program Paket A, B, C, Keaksaraan, Kecakapan Hidup, dan Taman Bacaan Masyarakat.',
            ],
        );

        /** @var PrivateDocumentService $privateDocs */
        $privateDocs = app(PrivateDocumentService::class);

        if (! $profile->headmaster_signature_document_id) {
            $sigDoc = $privateDocs->storeRawContent(
                $this->generateSignaturePng(),
                'ttd-ketua-pkbm.png',
                'image/png',
                'ttd_pejabat',
                $profile,
                $ketua,
            );
            $profile->update(['headmaster_signature_document_id' => $sigDoc->id]);
        }

        if (! $profile->institution_stamp_document_id) {
            $stampDoc = $privateDocs->storeRawContent(
                $this->generateStampPng(),
                'stempel-resmi-pkbm.png',
                'image/png',
                'stempel_lembaga',
                $profile,
                $ketua,
            );
            $profile->update(['institution_stamp_document_id' => $stampDoc->id]);
        }

        $facilities = [
            [
                'code' => 'RBL-01',
                'name' => 'Ruang Belajar Melati (Kelas Tatap Muka Utama)',
                'category' => 'ruang_belajar',
                'capacity' => 30,
                'quantity' => 1,
                'condition' => 'baik',
                'description' => 'Ruang belajar berpendingin udara dilengkapi proyektor interaktif, papan tulis kaca, dan tata letak meja diskusi fleksibel.',
                'is_public_featured' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'RBL-02',
                'name' => 'Ruang Tutorial Kenanga (Kelas Malam & Paket C)',
                'category' => 'ruang_belajar',
                'capacity' => 24,
                'quantity' => 1,
                'condition' => 'baik',
                'description' => 'Digunakan untuk sesi tutorial malam bagi Warga Belajar pekerja serta klinik konsultasi modul mandiri.',
                'is_public_featured' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'TBM-01',
                'name' => 'Taman Bacaan Masyarakat (TBM) Karsa Aksara',
                'category' => 'tbm',
                'capacity' => 25,
                'quantity' => 1,
                'condition' => 'baik',
                'description' => 'Ruang baca publik dengan koleksi modul kesetaraan Kemendikdasmen, buku keterampilan usaha, sastra Indonesia, dan sudut baca anak.',
                'is_public_featured' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'BKL-01',
                'name' => 'Laboratorium Komputer & Desain Grafis',
                'category' => 'bengkel_keterampilan',
                'capacity' => 20,
                'quantity' => 1,
                'condition' => 'baik',
                'description' => 'Dilengkapi 20 unit komputer praktik untuk pembelajaran TIK, desain grafis, pemasaran digital, dan simulasi ANBK/UPK.',
                'is_public_featured' => true,
                'sort_order' => 4,
            ],
            [
                'code' => 'BKL-02',
                'name' => 'Studio Praktik Tata Boga & Kewirausahaan',
                'category' => 'bengkel_keterampilan',
                'capacity' => 16,
                'quantity' => 1,
                'condition' => 'baik',
                'description' => 'Dapur praktik standar usaha mikro untuk pelatihan olahan pangan, pengemasan produk, dan perhitungan HPP.',
                'is_public_featured' => true,
                'sort_order' => 5,
            ],
            [
                'code' => 'INV-01',
                'name' => 'Perangkat Proyektor LCD & Layar Portabel',
                'category' => 'inventaris_alat',
                'capacity' => null,
                'quantity' => 4,
                'condition' => 'baik',
                'description' => 'Unit proyektor untuk mendukung presentasi modul dan kegiatan sosialisasi masyarakat.',
                'is_public_featured' => false,
                'sort_order' => 6,
            ],
            [
                'code' => 'KTR-01',
                'name' => 'Ruang Sekretariat, Operator Dapodik & Layanan PPDB',
                'category' => 'kantor',
                'capacity' => 8,
                'quantity' => 1,
                'condition' => 'baik',
                'description' => 'Pusat layanan informasi warga, verifikasi berkas PPDB, arsip buku induk, dan konsultasi tutor.',
                'is_public_featured' => true,
                'sort_order' => 7,
            ],
        ];

        $facilityModels = [];
        foreach ($facilities as $item) {
            $facilityModels[$item['code']] = Facility::query()->updateOrCreate(
                ['code' => $item['code']],
                $item,
            );
        }

        if (FacilityBooking::query()->count() === 0) {
            FacilityBooking::query()->create([
                'facility_id' => $facilityModels['RBL-02']->id,
                'booked_by' => $tutorUser->id,
                'approved_by' => $tuUser->id,
                'purpose' => 'Tutorial Matematika Terapan Paket C Fase E',
                'notes' => 'Memerlukan papan tulis tambahan dan proyektor.',
                'starts_at' => now()->addDays(2)->setTime(18, 30),
                'ends_at' => now()->addDays(2)->setTime(20, 30),
                'status' => 'disetujui',
            ]);

            FacilityBooking::query()->create([
                'facility_id' => $facilityModels['BKL-01']->id,
                'booked_by' => $tutorUser->id,
                'approved_by' => null,
                'purpose' => 'Klinik Latihan Soal UPK Berbasis Komputer',
                'notes' => 'Untuk 18 Warga Belajar Paket C Fase F.',
                'starts_at' => now()->addDays(4)->setTime(14, 0),
                'ends_at' => now()->addDays(4)->setTime(16, 30),
                'status' => 'diajukan',
            ]);

            FacilityBooking::query()->create([
                'facility_id' => $facilityModels['TBM-01']->id,
                'booked_by' => $tuUser->id,
                'approved_by' => $ketua->id,
                'purpose' => 'Bedah Buku Literasi Keuangan Keluarga Warga Sekitar',
                'notes' => 'Terbuka untuk masyarakat RW 07 dan wali WB.',
                'starts_at' => now()->addDays(6)->setTime(9, 0),
                'ends_at' => now()->addDays(6)->setTime(11, 30),
                'status' => 'disetujui',
            ]);
        }

        $books = [
            ['TBM-001', 'Modul Pendidikan Kesetaraan Paket C: Bahasa Indonesia Fase E', 'Tim Kemendikdasmen', 'Direktorat PMPK', 2025, 'Modul Kesetaraan', '978-602-244-801-1', 15, 12],
            ['TBM-002', 'Modul Pendidikan Kesetaraan Paket C: Matematika Terapan', 'Tim Kemendikdasmen', 'Direktorat PMPK', 2025, 'Modul Kesetaraan', '978-602-244-802-8', 15, 11],
            ['TBM-003', 'Modul Pendidikan Kesetaraan Paket B: Ilmu Pengetahuan Alam', 'Tim Kemendikdasmen', 'Direktorat PMPK', 2024, 'Modul Kesetaraan', '978-602-244-712-0', 12, 10],
            ['TBM-004', 'Panduan Praktis Kewirausahaan Kuliner Skala Rumahan', 'Sri Wahyuni', 'Pustaka Karsa', 2024, 'Keterampilan & Usaha', '978-623-501-112-4', 8, 6],
            ['TBM-005', 'Desain Grafis Pemula untuk Promosi UMKM Lokal', 'Arif Budiman', 'Cipta Karya Bandung', 2025, 'Teknologi & Digital', '978-623-501-245-9', 6, 5],
            ['TBM-006', 'Membaca dan Menulis Lancar untuk Warga Dewasa', 'Dr. Ratna Sari', 'Balai Pustaka Edukasi', 2023, 'Keaksaraan', '978-602-891-334-2', 20, 18],
            ['TBM-007', 'Pengelolaan Keuangan Keluarga & Pencatatan Usaha Mikro', 'Dewi Anggraeni', 'Gramedia Pustaka', 2025, 'Keterampilan & Usaha', '978-623-102-881-0', 10, 8],
            ['TBM-008', 'Laskar Pelangi (Edisi Literasi Remaja)', 'Andrea Hirata', 'Bentang Pustaka', 2021, 'Sastra & Bacaan Umum', '978-979-3062-79-2', 5, 4],
            ['TBM-009', 'Bumi Manusia (Koleksi Bacaan Paket C)', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 2020, 'Sastra & Bacaan Umum', '978-979-97312-3-4', 4, 3],
            ['TBM-010', 'Atlas Sejarah Nusantara & Geografi Indonesia', 'Tim Redaksi Geografi', 'Erlangga', 2024, 'Referensi Umum', '978-623-266-410-1', 6, 6],
            ['TBM-011', 'Dasar-Dasar Bahasa Inggris Komunikasi Dunia Kerja', 'Hendra Pratama', 'Andi Offset', 2025, 'Bahasa & Komunikasi', '978-623-01-4421-3', 9, 7],
            ['TBM-012', 'Kumpulan Cerita Rakyat Jawa Barat untuk Anak', 'Taufik Hidayat', 'Kiblat Buku Utama', 2023, 'Bacaan Anak', '978-602-412-510-7', 10, 9],
        ];

        foreach ($books as [$code, $title, $author, $publisher, $year, $category, $isbn, $total, $available]) {
            TbmCollection::query()->updateOrCreate(
                ['code' => $code],
                [
                    'title' => $title,
                    'author' => $author,
                    'publisher' => $publisher,
                    'publication_year' => $year,
                    'category' => $category,
                    'isbn' => $isbn,
                    'stock_total' => $total,
                    'stock_available' => $available,
                    'synopsis' => "Koleksi bacaan {$category} yang tersedia untuk dibaca di tempat maupun dipinjam oleh Warga Belajar dan masyarakat sekitar di TBM Karsa Aksara.",
                    'is_featured_public' => true,
                ],
            );
        }

        DocumentVerification::query()->updateOrCreate(
            ['verification_code' => 'KRS-2026-VALID001'],
            [
                'document_type' => 'skl',
                'document_number' => '421.9/018/SKL-PKBM/VI/2026',
                'holder_name' => 'Fajar Nugroho',
                'holder_identifier_masked' => 'NIS 202403012 • Program Paket C (Setara SMA)',
                'summary_json' => [
                    'Program' => 'Paket C (Setara SMA/MA)',
                    'Tahun Lulus' => '2025/2026',
                    'Status Kelulusan' => 'Lulus Memenuhi Capaian SKK',
                ],
                'issued_at' => now()->subMonths(2),
                'signer_name' => $profile->headmaster_name,
                'signer_role' => 'Ketua PKBM Karsa Belajar Nusantara',
                'status' => 'valid',
            ],
        );

        DocumentVerification::query()->updateOrCreate(
            ['verification_code' => 'KRS-2026-REVOKED02'],
            [
                'document_type' => 'surat_resmi',
                'document_number' => '421.9/009/SK-AKTIF/II/2026',
                'holder_name' => 'Andi Kurniawan',
                'holder_identifier_masked' => 'NIS 202502019 • Program Paket B (Setara SMP)',
                'summary_json' => [
                    'Program' => 'Paket B (Setara SMP/MTs)',
                    'Keterangan' => 'Digantikan dengan surat pembaruan nomor 421.9/022/SK-AKTIF/V/2026',
                ],
                'issued_at' => now()->subMonths(5),
                'signer_name' => $profile->headmaster_name,
                'signer_role' => 'Ketua PKBM Karsa Belajar Nusantara',
                'status' => 'dicabut',
                'revoked_reason' => 'Terdapat perbaikan penulisan tempat lahir; dokumen resmi terbaru telah diterbitkan dengan kode verifikasi baru.',
            ],
        );
    }

    private function generateLogoPng(): string
    {
        $img = imagecreatetruecolor(240, 240);
        imagesavealpha($img, true);
        $bg = imagecolorallocate($img, 20, 83, 61);
        $accent = imagecolorallocate($img, 184, 93, 25);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $bg);
        imagefilledrectangle($img, 0, 198, 240, 240, $accent);
        imagerectangle($img, 14, 14, 226, 226, $white);
        imagestring($img, 5, 86, 82, 'KARSA', $white);
        imagestring($img, 4, 78, 114, 'BELAJAR', $white);
        imagestring($img, 2, 74, 212, 'PKBM NUSANTARA', $white);

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $bgRgb
     * @param  array{0: int, 1: int, 2: int}  $accentRgb
     */
    private function generateBannerPng(string $title, string $subtitle, array $bgRgb, array $accentRgb): string
    {
        $img = imagecreatetruecolor(1200, 630);
        $bg = imagecolorallocate($img, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $panel = imagecolorallocate($img, 24, 98, 72);
        $white = imagecolorallocate($img, 250, 248, 245);
        imagefill($img, 0, 0, $bg);
        imagefilledrectangle($img, 60, 60, 1140, 570, $panel);
        imagefilledrectangle($img, 60, 540, 1140, 570, $accent);
        imagestring($img, 5, 110, 250, $title, $white);
        imagestring($img, 4, 110, 295, $subtitle, $white);

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    private function generateSignaturePng(): string
    {
        $img = imagecreatetruecolor(320, 120);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);
        imagefill($img, 0, 0, $transparent);
        $ink = imagecolorallocate($img, 15, 23, 42);
        imagesetthickness($img, 3);
        imageline($img, 35, 80, 95, 32, $ink);
        imageline($img, 95, 32, 125, 76, $ink);
        imageline($img, 125, 76, 178, 36, $ink);
        imageline($img, 178, 36, 210, 74, $ink);
        imageline($img, 210, 74, 275, 48, $ink);
        imageline($img, 45, 92, 265, 88, $ink);

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    private function generateStampPng(): string
    {
        $img = imagecreatetruecolor(180, 180);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 255, 255, 255, 127);
        imagefill($img, 0, 0, $transparent);
        $stampColor = imagecolorallocate($img, 20, 83, 61);
        imagesetthickness($img, 3);
        imageellipse($img, 90, 90, 160, 160, $stampColor);
        imageellipse($img, 90, 90, 140, 140, $stampColor);
        imageline($img, 22, 72, 158, 72, $stampColor);
        imageline($img, 22, 108, 158, 108, $stampColor);
        imagestring($img, 3, 44, 82, 'KARSA BELAJAR', $stampColor);
        imagestring($img, 2, 54, 48, 'PKBM RESMI', $stampColor);
        imagestring($img, 2, 54, 118, 'BANDUNG', $stampColor);

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}

<?php

namespace Database\Seeders;

use App\Models\AlumniTestimonial;
use App\Models\CmsAlbum;
use App\Models\CmsCategory;
use App\Models\CmsDownload;
use App\Models\CmsEvent;
use App\Models\CmsFaq;
use App\Models\CmsPost;
use App\Models\DocumentSequence;
use App\Models\InstitutionProfile;
use App\Models\PublicInquiry;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CmsAndPublicContentSeeder extends Seeder
{
    public function run(): void
    {
        $cmsAdmin = User::query()->where('username', 'admin.cms')->firstOrFail();
        $ketua = User::query()->where('username', 'ketua.pkbm')->firstOrFail();
        $profile = InstitutionProfile::query()->firstOrFail();

        $categoriesData = [
            ['Berita Akademik', 'berita-akademik', 'berita', 1],
            ['Keterampilan & TBM', 'keterampilan-tbm', 'berita', 2],
            ['Pengumuman Resmi', 'pengumuman-resmi', 'pengumuman', 1],
            ['Kegiatan Belajar', 'kegiatan-belajar', 'galeri', 1],
            ['Praktik Keterampilan', 'praktik-keterampilan', 'galeri', 2],
            ['Brosur & PPDB', 'brosur-ppdb', 'unduhan', 1],
            ['Akademik & SKK', 'akademik-skk', 'unduhan', 2],
            ['Pendaftaran PPDB', 'pendaftaran-ppdb', 'faq', 1],
            ['Pembelajaran & Ijazah', 'pembelajaran-ijazah', 'faq', 2],
            ['Biaya & Beasiswa BOP', 'biaya-beasiswa-bop', 'faq', 3],
        ];

        $cats = [];
        foreach ($categoriesData as [$name, $slug, $type, $order]) {
            $cats[$slug] = CmsCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'type' => $type,
                    'sort_order' => $order,
                ],
            );
        }

        // Seed 6 Posts (5 terbit, 1 draft for testing draft isolation)
        $postsData = [
            [
                'category_id' => $cats['pengumuman-resmi']->id,
                'title' => 'Penerimaan Warga Belajar Baru Gelombang 1 Tahun Ajaran 2026/2027 Resmi Dibuka',
                'slug' => 'penerimaan-warga-belajar-baru-2026-2027',
                'type' => 'pengumuman',
                'excerpt' => 'PKBM Karsa Belajar Nusantara membuka pendaftaran Paket A, Paket B, Paket C, Keaksaraan, dan Kursus Kecakapan Hidup dengan jadwal belajar fleksibel.',
                'content_html' => '<p>PKBM Karsa Belajar Nusantara secara resmi membuka Penerimaan Peserta Didik Baru (PPDB) Gelombang 1 Tahun Ajaran 2026/2027 untuk seluruh layanan Pendidikan Kesetaraan, Pendidikan Keaksaraan, dan Kursus Kecakapan Hidup.</p><h3>Keunggulan Layanan Kami</h3><ul><li>Tersedia pilihan kelas Tatap Muka, Tutorial Malam/Akhir Pekan, serta belajar Mandiri berbasis modul.</li><li>Tersedia pembebasan biaya penuh melalui subsidi BOP Kesetaraan bagi Warga Belajar yang memenuhi kriteria sosial ekonomi.</li><li>Seluruh data Warga Belajar tercatat resmi pada Dapodik Kemendikdasmen.</li></ul><p>Calon Warga Belajar dapat meninjau rincian syarat berkas pada halaman Program Pendidikan atau datang langsung ke sekretariat pada hari Senin hingga Sabtu.</p>',
                'status' => 'terbit',
                'is_pinned' => true,
                'published_at' => now()->subDays(2),
            ],
            [
                'category_id' => $cats['berita-akademik']->id,
                'title' => 'Sebanyak 18 Lulusan Pendidikan Kesetaraan Tahun 2026 Dinyatakan Lulus dan Melanjutkan Karier',
                'slug' => 'kelulusan-pendidikan-kesetaraan-2026',
                'type' => 'berita',
                'excerpt' => 'Lulusan Paket A, Paket B, dan Paket C tahun ajaran lalu mencatatkan serapan tinggi pada jenjang perguruan tinggi dan wirausaha mandiri.',
                'content_html' => '<p>Acara pelepasan lulusan PKBM Karsa Belajar Nusantara berlangsung khidmat di Aula Karsa Aksara. Sebanyak 18 lulusan telah menyelesaikan seluruh target Satuan Kredit Kompetensi (SKK) dan lulus Ujian Pendidikan Kesetaraan (UPK).</p><p>Dari hasil pemetaan awal alumni, lulusan Paket C kini telah diterima di berbagai perguruan tinggi vokasi, bekerja di sektor jasa kreatif, serta merintis usaha kuliner berbasis digital.</p>',
                'status' => 'terbit',
                'is_pinned' => false,
                'published_at' => now()->subDays(7),
            ],
            [
                'category_id' => $cats['keterampilan-tbm']->id,
                'title' => 'Workshop Desain Kemasan Produk UMKM bagi Warga Belajar Paket C dan Masyarakat Sekitar',
                'slug' => 'workshop-desain-kemasan-umkm',
                'type' => 'berita',
                'excerpt' => 'Kolaborasi kelas keterampilan desain grafis dan studio tata boga menghasilkan 25 prototipe kemasan siap jual untuk pelaku usaha mikro lokal.',
                'content_html' => '<p>Laboratorium Komputer PKBM Karsa Belajar Nusantara menyelenggarakan pelatihan intensif desain label dan kemasan produk pangan selama dua hari bersama instruktur praktisi.</p><p>Warga Belajar tidak hanya mempraktikkan perangkat lunak desain, tetapi juga menyusun informasi nilai gizi sederhana, kode produksi, dan strategi pemasaran di kanal daring lokal.</p>',
                'status' => 'terbit',
                'is_pinned' => false,
                'published_at' => now()->subDays(12),
            ],
            [
                'category_id' => $cats['keterampilan-tbm']->id,
                'title' => 'TBM Karsa Aksara Menambah 120 Judul Buku Baru untuk Warga dan Anak Sekitar',
                'slug' => 'tbm-karsa-aksara-tambah-koleksi-buku',
                'type' => 'berita',
                'excerpt' => 'Koleksi terbaru mencakup modul Kurikulum Merdeka Kesetaraan, buku keterampilan praktis, serta cerita rakyat Nusantara.',
                'content_html' => '<p>Taman Bacaan Masyarakat (TBM) Karsa Aksara kembali memperbarui rak bacaan publik dengan tambahan buku-buku fiksi, nonfiksi keterampilan usaha, dan modul belajar kesetaraan edisi terbaru.</p><p>Warga sekitar maupun Warga Belajar dapat berkunjung gratis setiap Senin hingga Sabtu serta menelusuri ketersediaan buku melalui portal belajar.</p>',
                'status' => 'terbit',
                'is_pinned' => false,
                'published_at' => now()->subDays(18),
            ],
            [
                'category_id' => $cats['pengumuman-resmi']->id,
                'title' => 'Jadwal Orientasi Belajar dan Pembagian Modul Semester Ganjil 2026/2027',
                'slug' => 'jadwal-orientasi-semester-ganjil-2026',
                'type' => 'pengumuman',
                'excerpt' => 'Seluruh Warga Belajar baru dan lanjutan diharap hadir pada sesi pengenalan sistem SKK serta pengambilan modul cetak.',
                'content_html' => '<p>Orientasi Warga Belajar Semester Ganjil 2026/2027 akan dilaksanakan secara bertahap agar tetap nyaman bagi Warga Belajar yang bekerja. Mohon membawa bukti pendaftaran atau kartu identitas Warga Belajar saat pengambilan modul cetak.</p>',
                'status' => 'terbit',
                'is_pinned' => false,
                'published_at' => now()->subDays(22),
            ],
            [
                'category_id' => $cats['berita-akademik']->id,
                'title' => 'Rancangan Internal Evaluasi Tengah Semester (Draft Belum Terbit)',
                'slug' => 'rancangan-internal-evaluasi-draft',
                'type' => 'berita',
                'excerpt' => 'Naskah internal evaluasi akademik yang masih berada pada status draft.',
                'content_html' => '<p>Konten ini masih berstatus draft dan tidak boleh tampil pada halaman publik sebelum diterbitkan oleh Admin CMS.</p>',
                'status' => 'draft',
                'is_pinned' => false,
                'published_at' => null,
            ],
        ];

        foreach ($postsData as $idx => $post) {
            $thumbPath = "posts/post-cover-{$idx}.png";
            Storage::disk('public')->put($thumbPath, $this->generatePhotoPng(
                $post['type'] === 'pengumuman' ? 'PENGUMUMAN RESMI' : 'BERITA KARSA BELAJAR',
                mb_strimwidth($post['title'], 0, 56, '...'),
                $post['type'] === 'pengumuman' ? [184, 93, 25] : [20, 83, 61],
            ));

            CmsPost::query()->updateOrCreate(
                ['slug' => $post['slug']],
                [
                    ...$post,
                    'author_id' => $cmsAdmin->id,
                    'thumbnail_public_path' => $thumbPath,
                    'meta_title' => $post['title'],
                    'meta_description' => $post['excerpt'],
                ],
            );
        }

        // Seed 4 Events
        $eventsData = [
            [
                'title' => 'Sosialisasi PPDB Kesetaraan & Konsultasi Penempatan Fase SKK',
                'slug' => 'sosialisasi-ppdb-kesetaraan-2026',
                'description_html' => '<p>Sesi tanya jawab terbuka bagi calon Warga Belajar dan orang tua/wali mengenai syarat dokumen, konversi nilai rapor pindahan, dan jadwal kelas malam.</p>',
                'location' => 'Ruang Belajar Melati & TBM Karsa Aksara',
                'learning_mode' => 'umum',
                'starts_at' => now()->addDays(5)->setTime(9, 0),
                'ends_at' => now()->addDays(5)->setTime(12, 0),
                'status' => 'terbit',
            ],
            [
                'title' => 'Kelas Tutorial Perdana Paket C Fase E & F (Matematika & Bahasa Indonesia)',
                'slug' => 'tutorial-perdana-paket-c-2026',
                'description_html' => '<p>Pertemuan tatap muka awal bersama Tutor pengampu untuk pemetaan target SKK semester berjalan dan pembagian modul digital.</p>',
                'location' => 'Ruang Tutorial Kenanga',
                'learning_mode' => 'tutorial',
                'starts_at' => now()->addDays(9)->setTime(18, 30),
                'ends_at' => now()->addDays(9)->setTime(20, 30),
                'status' => 'terbit',
            ],
            [
                'title' => 'Praktik Studio Tata Boga: Pengemasan Produk Pangan & Hitung HPP',
                'slug' => 'praktik-tata-boga-hpp',
                'description_html' => '<p>Sesi praktik langsung bagi peserta Kursus Kecakapan Hidup dan peminatan keterampilan Paket B & C.</p>',
                'location' => 'Studio Praktik Tata Boga',
                'learning_mode' => 'tatap_muka',
                'starts_at' => now()->addDays(14)->setTime(13, 30),
                'ends_at' => now()->addDays(14)->setTime(16, 30),
                'status' => 'terbit',
            ],
            [
                'title' => 'Pelepasan Lulusan Pendidikan Kesetaraan Tahun Ajaran 2025/2026',
                'slug' => 'pelepasan-lulusan-2026',
                'description_html' => '<p>Penyerahan Surat Keterangan Lulus (SKL) dan apresiasi karya keterampilan Warga Belajar Paket A, B, dan C.</p>',
                'location' => 'Aula PKBM Karsa Belajar Nusantara',
                'learning_mode' => 'umum',
                'starts_at' => now()->subDays(25)->setTime(8, 30),
                'ends_at' => now()->subDays(25)->setTime(12, 30),
                'status' => 'terbit',
            ],
        ];

        foreach ($eventsData as $event) {
            CmsEvent::query()->updateOrCreate(
                ['slug' => $event['slug']],
                [...$event, 'created_by' => $cmsAdmin->id],
            );
        }

        // Seed 3 Gallery Albums with real PNG photos
        $albumsData = [
            [
                'category_id' => $cats['kegiatan-belajar']->id,
                'title' => 'Suasana Kelas Tutorial Malam Paket C',
                'slug' => 'suasana-kelas-tutorial-malam-paket-c',
                'description' => 'Dokumentasi diskusi aktif Warga Belajar pekerja bersama Tutor pengampu di Ruang Tutorial Kenanga.',
                'event_date' => now()->subDays(10)->toDateString(),
                'photos' => [
                    ['Diskusi pemecahan soal matematika kontekstual', 'Warga Belajar Paket C berdiskusi matematika bersama tutor di papan tulis', [20, 83, 61]],
                    ['Presentasi tugas proyek pemberdayaan masyarakat', 'Kelompok Warga Belajar memaparkan rencana proyek komunitas', [30, 64, 110]],
                ],
            ],
            [
                'category_id' => $cats['praktik-keterampilan']->id,
                'title' => 'Pelatihan Desain Grafis & Studio Tata Boga',
                'slug' => 'pelatihan-desain-grafis-dan-tata-boga',
                'description' => 'Praktik keterampilan produktif lintas program sebagai bagian dari capaian SKK Keterampilan.',
                'event_date' => now()->subDays(16)->toDateString(),
                'photos' => [
                    ['Praktik pembuatan katalog digital produk UMKM di Lab Komputer', 'Peserta kelas keterampilan menggunakan komputer di laboratorium desain grafis', [184, 93, 25]],
                    ['Uji cita rasa dan pengemasan produk olahan pangan higienis', 'Warga Belajar mengemas produk olahan pangan di studio tata boga', [120, 65, 35]],
                ],
            ],
            [
                'category_id' => $cats['kegiatan-belajar']->id,
                'title' => 'Sabtu Literasi di Taman Bacaan Masyarakat (TBM)',
                'slug' => 'sabtu-literasi-tbm-karsa-aksara',
                'description' => 'Kegiatan membaca bersama warga sekitar, anak usia sekolah dasar, dan Warga Belajar Paket A.',
                'event_date' => now()->subDays(24)->toDateString(),
                'photos' => [
                    ['Membaca cerita rakyat Nusantara bersama relawan TBM', 'Anak-anak dan warga membaca buku bersama di TBM Karsa Aksara', [20, 83, 61]],
                    ['Penataan koleksi modul kesetaraan terbaru di rak perpustakaan', 'Pengelola TBM menata modul pendidikan kesetaraan di rak buku', [51, 65, 85]],
                ],
            ],
        ];

        foreach ($albumsData as $aIdx => $albumData) {
            $photos = $albumData['photos'];
            unset($albumData['photos']);

            $album = CmsAlbum::query()->updateOrCreate(
                ['slug' => $albumData['slug']],
                [
                    ...$albumData,
                    'is_published' => true,
                    'sort_order' => $aIdx + 1,
                ],
            );

            if ($album->photos()->count() === 0) {
                foreach ($photos as $pIdx => [$caption, $altText, $rgb]) {
                    $photoPath = "gallery/{$album->slug}-{$pIdx}.png";
                    Storage::disk('public')->put($photoPath, $this->generatePhotoPng(
                        strtoupper($album->title),
                        $caption,
                        $rgb,
                    ));

                    $album->photos()->create([
                        'photo_public_path' => $photoPath,
                        'caption' => $caption,
                        'alt_text' => $altText,
                        'sort_order' => $pIdx + 1,
                    ]);

                    if ($pIdx === 0) {
                        $album->update(['cover_public_path' => $photoPath]);
                    }
                }
            }
        }

        // Seed 3 Real PDF Downloads via DomPDF
        $downloadsData = [
            [
                'category_id' => $cats['brosur-ppdb']->id,
                'title' => 'Brosur Resmi PPDB PKBM Karsa Belajar Nusantara 2026/2027',
                'slug' => 'brosur-ppdb-2026-2027',
                'description' => 'Informasi lengkap program Paket A, Paket B, Paket C, Keaksaraan, Kursus Kecakapan Hidup, syarat berkas, dan jadwal layanan.',
                'filename' => 'brosur-ppdb-karsa-belajar-2026-2027.pdf',
                'body' => 'Dokumen resmi penerimaan Warga Belajar baru dan pindahan Tahun Ajaran 2026/2027. Mencakup jalur Tatap Muka, Tutorial, dan Mandiri serta ketentuan pembebasan biaya subsidi BOP Kesetaraan.',
            ],
            [
                'category_id' => $cats['akademik-skk']->id,
                'title' => 'Kalender Akademik Pendidikan Kesetaraan Tahun Ajaran 2026/2027',
                'slug' => 'kalender-akademik-2026-2027',
                'description' => 'Jadwal semester ganjil dan genap, periode tutorial, asesmen sumatif, jadwal UPK, dan penerbitan e-Rapor Kesetaraan.',
                'filename' => 'kalender-akademik-karsa-belajar-2026-2027.pdf',
                'body' => 'Kalender akademik acuan bagi Tutor, Warga Belajar, dan Orang Tua/Wali selama Semester Ganjil dan Genap Tahun Ajaran 2026/2027.',
            ],
            [
                'category_id' => $cats['akademik-skk']->id,
                'title' => 'Panduan Kurikulum Merdeka Kesetaraan & Sistem SKK',
                'slug' => 'panduan-kurikulum-merdeka-skk',
                'description' => 'Penjelasan bobot Satuan Kredit Kompetensi (SKK), kelompok mata pelajaran umum, pemberdayaan, dan keterampilan.',
                'filename' => 'panduan-kurikulum-merdeka-skk-karsa-belajar.pdf',
                'body' => 'Panduan praktis memahami sistem Satuan Kredit Kompetensi (SKK), konversi pembelajaran tatap muka, tutorial, dan belajar mandiri sesuai regulasi Kemendikdasmen.',
            ],
        ];

        foreach ($downloadsData as $doc) {
            $path = 'downloads/'.$doc['filename'];
            $pdfBytes = Pdf::loadHTML(
                '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;padding:24px;color:#0F172A;line-height:1.6}h1{color:#14533D;font-size:18px;border-bottom:2px solid #14533D;padding-bottom:8px}p{font-size:12px}.meta{font-size:10px;color:#475569;margin-bottom:16px}</style></head><body>'
                .'<h1>'.e($doc['title']).'</h1>'
                .'<div class="meta">'.e($profile->name).' (NPSN: '.e($profile->npsn).') &bull; Akreditasi BAN-PDM '.e($profile->accreditation_grade).'</div>'
                .'<p>'.e($doc['description']).'</p>'
                .'<p>'.e($doc['body']).'</p>'
                .'<p><strong>Kontak Sekretariat:</strong> '.e($profile->address).', '.e($profile->city).' &bull; Telp: '.e($profile->phone).' &bull; Surel: '.e($profile->email).'</p>'
                .'</body></html>'
            )->setPaper('a4', 'portrait')->output();

            Storage::disk('public')->put($path, $pdfBytes);

            CmsDownload::query()->updateOrCreate(
                ['slug' => $doc['slug']],
                [
                    'category_id' => $doc['category_id'],
                    'title' => $doc['title'],
                    'description' => $doc['description'],
                    'file_public_path' => $path,
                    'original_filename' => $doc['filename'],
                    'file_size_bytes' => strlen($pdfBytes),
                    'mime_type' => 'application/pdf',
                    'is_published' => true,
                ],
            );
        }

        // Seed 8 FAQs
        $faqsData = [
            [$cats['pendaftaran-ppdb']->id, 'Apakah ada batasan usia untuk mendaftar Paket A, Paket B, atau Paket C?', '<p>Tidak ada batasan usia atas. Pendidikan Kesetaraan di PKBM Karsa Belajar Nusantara terbuka bagi usia sekolah yang berhalangan mengikuti sekolah formal maupun masyarakat dewasa yang bekerja.</p>', 1],
            [$cats['pendaftaran-ppdb']->id, 'Saya putus sekolah di kelas XI SMA, apakah harus mengulang dari kelas X?', '<p>Tidak perlu mengulang dari awal. Dengan melampirkan rapor terakhir dan surat pindah dari sekolah asal, tim akademik kami akan melakukan penyetaraan capaian SKK agar Anda dapat ditempatkan pada Tingkatan/Fase lanjutan yang sesuai.</p>', 2],
            [$cats['pembelajaran-ijazah']->id, 'Apakah ijazah Paket A, B, dan C diakui resmi oleh negara untuk kuliah atau melamar kerja?', '<p>Ya, sepenuhnya sah dan setara secara hukum dengan ijazah SD, SMP, dan SMA formal berdasarkan UU Sisdiknas dan regulasi Kemendikdasmen. Lulusan Paket C dapat mendaftar PTN/PTS, seleksi TNI/Polri, CPNS, maupun perusahaan swasta.</p>', 3],
            [$cats['pembelajaran-ijazah']->id, 'Bagaimana jadwal belajar jika saya bekerja penuh waktu di siang hari?', '<p>Kami menyediakan kombinasi modus belajar <strong>Tatap Muka</strong>, <strong>Tutorial Malam / Akhir Pekan</strong>, dan <strong>Belajar Mandiri</strong> berbasis modul sehingga Warga Belajar pekerja tetap dapat memenuhi target SKK tanpa mengganggu jam kerja.</p>', 4],
            [$cats['pembelajaran-ijazah']->id, 'Apa itu SKK (Satuan Kredit Kompetensi) pada Pendidikan Kesetaraan?', '<p>SKK adalah satuan pengakuan capaian kompetensi setiap mata pelajaran pada Pendidikan Kesetaraan. Satu SKK dapat ditempuh melalui kombinasi jam tatap muka, tutorial, dan penugasan mandiri.</p>', 5],
            [$cats['biaya-beasiswa-bop']->id, 'Apakah tersedia program bebas biaya atau beasiswa bagi keluarga kurang mampu?', '<p>Ya. PKBM Karsa Belajar Nusantara menyalurkan dukungan subsidi BOP Kesetaraan dan pembebasan biaya pendidikan (100% gratis) bagi Warga Belajar kategori yatim, dhuafa, atau penerima bantuan sosial setelah verifikasi berkas oleh pengelola.</p>', 6],
            [$cats['pendaftaran-ppdb']->id, 'Bagaimana cara memeriksa keaslian Rapor atau SKL yang diterbitkan PKBM ini?', '<p>Setiap Rapor Kesetaraan, Surat Keterangan Lulus (SKL), dan surat resmi dilengkapi QR Code unik yang dapat dipindai langsung menuju halaman <strong>Verifikasi Dokumen</strong> di situs ini.</p>', 7],
            [$cats['pembelajaran-ijazah']->id, 'Apakah masyarakat umum boleh berkunjung ke Taman Bacaan Masyarakat (TBM)?', '<p>Boleh dan gratis. TBM Karsa Aksara terbuka untuk warga sekitar, anak-anak, maupun orang tua setiap hari Senin sampai Sabtu pada jam layanan sekretariat.</p>', 8],
        ];

        foreach ($faqsData as [$catId, $question, $answerHtml, $order]) {
            CmsFaq::query()->updateOrCreate(
                ['question' => $question],
                [
                    'category_id' => $catId,
                    'answer_html' => $answerHtml,
                    'sort_order' => $order,
                    'is_published' => true,
                ],
            );
        }

        // Seed 4 Published Alumni Testimonials + 1 Draft
        $testimonialsData = [
            [
                'alumni_name' => 'Fajar Nugroho',
                'program_label' => 'Lulusan Paket C — Angkatan 2026',
                'current_occupation_or_campus' => 'Mahasiswa Teknik Informatika, Politeknik Negeri Bandung',
                'quote_text' => 'Sempat berhenti sekolah karena membantu orang tua, kelas tutorial malam di Karsa Belajar membuat saya tetap bisa bekerja sambil menuntaskan Paket C hingga akhirnya lolos kuliah vokasi.',
                'is_published' => true,
                'sort_order' => 1,
            ],
            [
                'alumni_name' => 'Novianti Kusuma',
                'program_label' => 'Lulusan Paket C & Kursus Tata Boga — Angkatan 2025',
                'current_occupation_or_campus' => 'Pemilik Usaha Katering Rumahan Dapur Karsa',
                'quote_text' => 'Selain mendapatkan ijazah setara SMA, praktik studio tata boga dan hitung modal usaha dari instruktur PKBM langsung saya terapkan hingga usaha katering rumahan kini memiliki 4 pegawai.',
                'is_published' => true,
                'sort_order' => 2,
            ],
            [
                'alumni_name' => 'Darmawan Putra',
                'program_label' => 'Lulusan Paket B — Angkatan 2025',
                'current_occupation_or_campus' => 'Warga Belajar Lanjutan Paket C Fase E',
                'quote_text' => 'Para tutornya sabar membimbing satu per satu dan modul belajarnya mudah dipahami. Saya jadi jauh lebih percaya diri melanjutkan ke Paket C.',
                'is_published' => true,
                'sort_order' => 3,
            ],
            [
                'alumni_name' => 'Ibu Sulastri',
                'program_label' => 'Alumni Pendidikan Keaksaraan Usaha Mandiri — 2025',
                'current_occupation_or_campus' => 'Pedagang Sayur & Sembako Pasar Sadang Serang',
                'quote_text' => 'Sekarang saya sudah lancar membaca catatan belanja, menulis nota pelanggan, dan tidak bingung lagi saat mengurus administrasi di kelurahan.',
                'is_published' => true,
                'sort_order' => 4,
            ],
            [
                'alumni_name' => 'Calon Testimoni Belum Dikurasi',
                'program_label' => 'Lulusan Paket C — 2026',
                'current_occupation_or_campus' => 'Karyawan Retail',
                'quote_text' => 'Masih menunggu kurasi admin CMS sebelum ditampilkan di beranda publik.',
                'is_published' => false,
                'sort_order' => 99,
            ],
        ];

        foreach ($testimonialsData as $item) {
            AlumniTestimonial::query()->updateOrCreate(
                ['alumni_name' => $item['alumni_name']],
                [...$item, 'curated_by' => $ketua->id],
            );
        }

        // Seed 3 Public Inquiries
        $inquiries = [
            [
                'ticket_code' => 'PSN-2026-0001',
                'sender_name' => 'Dadan Hermawan',
                'sender_phone' => '081322114455',
                'sender_email' => 'dadan.h@example.id',
                'subject' => 'Tanya Pendaftaran Paket C Pindahan dari SMK Kelas XI',
                'message' => 'Selamat pagi, anak saya berhenti sekolah di kelas XI SMK tahun lalu. Dokumen apa saja yang perlu dibawa untuk penyetaraan ke Paket C?',
                'status' => 'baru',
                'handled_by' => null,
                'internal_notes' => null,
            ],
            [
                'ticket_code' => 'PSN-2026-0002',
                'sender_name' => 'Wati Suryati',
                'sender_phone' => '085721998877',
                'sender_email' => null,
                'subject' => 'Jadwal Kelas Malam untuk Pekerja Konveksi',
                'message' => 'Saya bekerja shift sampai jam 17.00 WIB. Apakah untuk Paket B tersedia jadwal tutorial malam hari atau hari Minggu?',
                'status' => 'diproses',
                'handled_by' => $cmsAdmin->id,
                'internal_notes' => 'Sudah dihubungi via WhatsApp, dijadwalkan konsultasi hari Sabtu pukul 10.00 WIB.',
            ],
            [
                'ticket_code' => 'PSN-2026-0003',
                'sender_name' => 'Heri Susanto',
                'sender_phone' => '081299004411',
                'sender_email' => 'heri.susanto@example.id',
                'subject' => 'Kerja Sama Donasi Buku Bacaan Anak untuk TBM',
                'message' => 'Komunitas kami ingin menyumbangkan 40 buku bacaan anak untuk TBM Karsa Aksara. Kapan kami dapat menyerahkannya ke sekretariat?',
                'status' => 'selesai',
                'handled_by' => $ketua->id,
                'internal_notes' => 'Buku telah diterima dengan baik dan dicatat pada inventaris TBM.',
                'replied_at' => now()->subDays(3),
            ],
        ];

        foreach ($inquiries as $inq) {
            PublicInquiry::query()->updateOrCreate(
                ['ticket_code' => $inq['ticket_code']],
                $inq,
            );
        }

        DocumentSequence::query()->updateOrCreate(
            ['sequence_key' => 'PSN-'.now()->format('Y')],
            ['last_number' => count($inquiries)],
        );
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function generatePhotoPng(string $heading, string $caption, array $rgb): string
    {
        $img = imagecreatetruecolor(960, 600);
        $bg = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
        $band = imagecolorallocate($img, max(0, $rgb[0] - 18), max(0, $rgb[1] - 18), max(0, $rgb[2] - 18));
        $white = imagecolorallocate($img, 250, 248, 245);
        $muted = imagecolorallocate($img, 226, 232, 240);
        imagefill($img, 0, 0, $bg);
        imagefilledrectangle($img, 0, 440, 960, 600, $band);
        imagerectangle($img, 36, 36, 924, 564, $white);
        imagestring($img, 5, 64, 240, mb_strimwidth($heading, 0, 68, '...'), $white);
        imagestring($img, 4, 64, 488, mb_strimwidth($caption, 0, 82, '...'), $muted);

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}

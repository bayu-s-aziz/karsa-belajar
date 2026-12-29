# Karsa Belajar — SIM Terpadu & Website Publik PKBM

**Karsa Belajar** adalah Sistem Informasi Manajemen (SIM) Terpadu sekaligus Website Publik berbasis CMS untuk **PKBM (Pusat Kegiatan Belajar Masyarakat)** yang selaras dengan praktik operasional Pendidikan Nonformal dan Kesetaraan di Indonesia (Paket A, Paket B, Paket C, Pendidikan Keaksaraan, Kursus Kecakapan Hidup, dan Taman Bacaan Masyarakat / TBM).

## Arsitektur & Teknologi Terkini

- **Backend:** Laravel 13, PHP 8.5, Inertia.js v3 (`inertiajs/inertia-laravel`), Laravel Fortify, Spatie Permission (RBAC), Spatie Activitylog (Audit Trail), DomPDF, OpenSpout, Chillerlan PHP QR Code, Spatie Honeypot, Symfony HTML Sanitizer.
- **Frontend:** React 19, TypeScript (strict mode), `@inertiajs/react` v3, Vite 8, Tailwind CSS v4, Radix UI / shadcn-style accessible primitives, Lucide Icons, TanStack Table v8, Recharts.
- **Database:** MySQL 8.4 LTS (`InnoDB`, `utf8mb4_unicode_ci`, strict SQL mode, `DECIMAL(15,2)` untuk nilai keuangan).

## Multi-Portal dalam Satu Aplikasi

1. `/` — **Website Publik PKBM** (Beranda editorial, Profil & Legalitas, Program Pendidikan, Berita & Pengumuman, Agenda, Galeri Kegiatan, Unduhan Publik, FAQ, Kontak, PPDB Online Multi-Langkah, Cek Status Pendaftaran, Verifikasi QR Rapor/SKL/Kuitansi/Surat Resmi, serta `sitemap.xml`).
2. `/admin` — **Workspace Manajemen** (Ketua PKBM, Operator Dapodik, Bendahara, Staf Tata Usaha, Admin Konten/CMS): Dashboard Eksekutif Lintas Modul (sebaran WB, tren kehadiran per modus belajar, kesiapan Dapodik, progres e-Rapor, serapan BOP vs RKAS, arus kas & antrean persetujuan), Pengelolaan Lembaga & Kop PDF, PPDB & Konversi Buku Induk WB, Rombel, Tutor/PTK, Periode Akademik, Kurikulum Merdeka & Pemetaan SKK, Jadwal Belajar 3 Modus, Monitoring Presensi & Jurnal, Penilaian SKK & e-Rapor PDF ber-QR Code, UPK, Kenaikan Fase & Pelulusan + SKL PDF + Nomor Seri Ijazah, Keuangan ISAK 335 (Tagihan/Pembayaran WB, Kuitansi QR PDF, Beasiswa/Subsidi berpersetujuan Ketua PKBM, RKAS & Realisasi Belanja BOP anti-overbudget, BKU & Rekap SPJ BOP PDF/Excel `.xlsx`), Persuratan Resmi Otomatis ber-QR Code & Verifikasi Pengajuan Surat WB, Alumni & Tracer Study + Kurasi Testimoni Website Publik, Pusat Ekspor Dapodik PKBM (`.xlsx`/`.csv`), Nominasi Peserta UPK & Rekap Akreditasi BAN-PDM (PDF/Excel), Sarpras/TBM, CMS Publik, dan Audit Log.
3. `/tutor` — **Workspace Pendidik / Tutor**: Profil & Perwalian Rombel, Jadwal Mengajar 3 Modus, Input Cepat Presensi & Jurnal Mengajar, Bank Modul Ajar Digital, Penugasan & Penilaian Tugas WB, Buku Nilai Formatif/Sumatif/Praktik & Ketuntasan SKK, Progres Penilaian & Unduh Surat Tugas Resmi PDF, Catatan Wali Rombel & Pratinjau e-Rapor PDF, serta Peminjaman Ruang Belajar.
4. `/belajar` — **Portal Warga Belajar & Orang Tua / Wali**: Identitas, Progres SKK Kumulatif & Rombel WB, Jadwal Belajar 3 Modus & Rekap Kehadiran, Bank Modul Ajar Digital terbaru, Pengumpulan Tugas Mandiri & Umpan Balik Tutor, Transparansi Nilai SKK & Unduh e-Rapor / SKL Resmi ber-QR Code, Tagihan Pendidikan, Beasiswa ramah privasi, Unggah Bukti Transfer & Kuitansi PDF, Pengajuan Surat Mandiri, Arsip Surat Resmi PDF, Formulir Tracer Study Alumni, serta Katalog Buku TBM.

## Instalasi Lokal

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
npm run build
```

## Pengujian & Audit Kualitas

```bash
php artisan test
./vendor/bin/pint --test
npx tsc --noEmit && npm run lint && npm run build
```

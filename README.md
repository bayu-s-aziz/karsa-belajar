# Karsa Belajar — SIM Terpadu & Website Publik PKBM

**Karsa Belajar** adalah Sistem Informasi Manajemen (SIM) Terpadu sekaligus Website Publik berbasis CMS untuk **PKBM (Pusat Kegiatan Belajar Masyarakat)** yang selaras dengan praktik operasional Pendidikan Nonformal dan Kesetaraan di Indonesia (Paket A, Paket B, Paket C, Pendidikan Keaksaraan, Kursus Kecakapan Hidup, dan Taman Bacaan Masyarakat / TBM).

## Arsitektur & Teknologi Terkini

- **Backend:** Laravel 13, PHP 8.5, Inertia.js v3 (`inertiajs/inertia-laravel`), Laravel Fortify, Spatie Permission (RBAC), Spatie Activitylog (Audit Trail), DomPDF, OpenSpout, Chillerlan PHP QR Code, Spatie Honeypot, Symfony HTML Sanitizer.
- **Frontend:** React 19, TypeScript (strict mode), `@inertiajs/react` v3, Vite 8, Tailwind CSS v4, Radix UI / shadcn-style accessible primitives, Lucide Icons, TanStack Table v8, Recharts.
- **Database:** MySQL 8.4 LTS (`InnoDB`, `utf8mb4_unicode_ci`, strict SQL mode, `DECIMAL(15,2)` untuk nilai keuangan).

## Multi-Portal dalam Satu Aplikasi

1. `/` — **Website Publik PKBM** (Beranda editorial, Profil & Legalitas, Program Pendidikan, Berita & Pengumuman, Agenda, Galeri Kegiatan, Unduhan Publik, FAQ, Kontak, PPDB Online Multi-Langkah, Cek Status Pendaftaran, Verifikasi QR Dokumen, dan `sitemap.xml`).
2. `/admin` — **Workspace Manajemen** (Ketua PKBM, Operator Dapodik, Bendahara, Staf Tata Usaha, Admin Konten/CMS).
3. `/tutor` — **Workspace Pendidik / Tutor**.
4. `/belajar` — **Portal Warga Belajar & Orang Tua / Wali**.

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

## Progres Pengembangan Bertahap

- [x] **Fase 0:** Blueprint Arsitektur, Skema MySQL 8.4, Peta Situs Publik & Pemilihan Nama (*Karsa Belajar*)
- [x] **Fase 1:** Fondasi Sistem, Auth, RBAC 8 Role, Audit Log, Private Storage Signed URL, Profil Lembaga & Kop PDF, Sarpras/TBM, Website Publik & CMS Penuh (Modul A & B)
- [x] **Fase 2:** PPDB Online/Offline, Cek Status Publik, Buku Induk WB & Manajemen Tutor (Modul C & D)
- [ ] **Fase 3:** Akademik Kesetaraan, Kurikulum Merdeka, SKK, Jadwal, Presensi & Modul Ajar (Modul E)
- [ ] **Fase 4:** Penilaian, e-Rapor Kesetaraan PDF, UPK, Kelulusan & Verifikasi QR Publik (Modul F)
- [ ] **Fase 5:** Keuangan, Tagihan, Beasiswa/Subsidi & Pelaporan BOP Kesetaraan ISAK 335 (Modul G)
- [ ] **Fase 6:** Persuratan Otomatis, Alumni/Tracer Study, Dashboard Eksekutif & Ekspor Dapodik/BAN-PDM (Modul H & I)

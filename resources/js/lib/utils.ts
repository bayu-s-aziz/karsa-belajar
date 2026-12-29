import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';
import type { BadgeProps } from '@/components/ui/primitives';

export function cn(...inputs: ClassValue[]): string {
    return twMerge(clsx(inputs));
}

export function formatTanggal(isoString: string | null | undefined, withTime = false): string {
    if (!isoString) {
        return '-';
    }

    const date = new Date(isoString);
    if (Number.isNaN(date.getTime())) {
        return isoString;
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    }).format(date);
}

export function formatRupiah(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    const numeric = typeof value === 'string' ? Number(value) : value;
    if (Number.isNaN(numeric)) {
        return '-';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(numeric);
}

export function formatUkuranBerkas(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export function labelModusBelajar(mode: string): string {
    switch (mode) {
        case 'tatap_muka':
            return 'Tatap Muka';
        case 'tutorial':
            return 'Tutorial';
        case 'mandiri':
            return 'Mandiri / Daring';
        case 'campuran':
            return 'Campuran (Tatap Muka & Tutorial)';
        case 'umum':
            return 'Terbuka / Umum';
        default:
            return mode;
    }
}

export function labelKategoriProgram(category: string): string {
    switch (category) {
        case 'kesetaraan':
            return 'Pendidikan Kesetaraan';
        case 'keaksaraan':
            return 'Pendidikan Keaksaraan';
        case 'kursus_keterampilan':
            return 'Kursus & Kecakapan Hidup';
        default:
            return category;
    }
}

export function labelKategoriSarpras(category: string): string {
    switch (category) {
        case 'ruang_belajar':
            return 'Ruang Belajar';
        case 'tbm':
            return 'Taman Bacaan (TBM)';
        case 'bengkel_keterampilan':
            return 'Lab / Studio Keterampilan';
        case 'kantor':
            return 'Sekretariat & Layanan';
        case 'ibadah':
            return 'Ruang Ibadah';
        case 'sanitasi':
            return 'Sanitasi';
        case 'inventaris_alat':
            return 'Inventaris Alat Praktik';
        default:
            return category;
    }
}

export function labelStatusPpdb(status: string): string {
    switch (status) {
        case 'menunggu_verifikasi':
            return 'Menunggu Verifikasi';
        case 'perlu_revisi':
            return 'Perlu Revisi Berkas';
        case 'diterima':
            return 'Diterima';
        case 'ditolak':
            return 'Ditolak';
        case 'dikonversi_wb':
            return 'Aktif di Buku Induk WB';
        default:
            return status;
    }
}

export function toneStatusPpdb(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'menunggu_verifikasi':
            return 'info';
        case 'perlu_revisi':
            return 'warning';
        case 'diterima':
            return 'success';
        case 'dikonversi_wb':
            return 'primary';
        case 'ditolak':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelStatusWb(status: string): string {
    switch (status) {
        case 'aktif':
            return 'Aktif';
        case 'cuti':
            return 'Cuti Belajar';
        case 'mutasi_keluar':
            return 'Mutasi Keluar';
        case 'putus_belajar':
            return 'Putus Belajar';
        case 'lulus':
            return 'Lulus / Alumni';
        default:
            return status;
    }
}

export function toneStatusWb(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'aktif':
            return 'success';
        case 'cuti':
            return 'warning';
        case 'lulus':
            return 'primary';
        case 'mutasi_keluar':
            return 'info';
        case 'putus_belajar':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelKategoriDokumen(category: string): string {
    switch (category) {
        case 'kk':
            return 'Kartu Keluarga (KK)';
        case 'akta_lahir':
            return 'Akta Kelahiran';
        case 'ktp_kia':
            return 'KTP / KIA';
        case 'pas_foto':
            return 'Pas Foto 3x4';
        case 'ijazah_sebelumnya':
            return 'Ijazah / Rapor Terakhir';
        case 'rapor_sebelumnya':
            return 'Rapor Terakhir';
        case 'surat_pindah':
            return 'Surat Pindah / Mutasi';
        case 'modul_ajar':
            return 'Modul Ajar Digital';
        case 'lampiran_tugas':
            return 'Lampiran Soal / Lembar Kerja';
        case 'jawaban_tugas':
            return 'Berkas Jawaban Warga Belajar';
        case 'bukti_bayar':
            return 'Bukti Pembayaran Warga Belajar';
        case 'nota_bop':
            return 'Bukti Kuitansi / Nota Belanja BOP';
        default:
            return category;
    }
}

export function labelHari(day: number): string {
    switch (day) {
        case 1:
            return 'Senin';
        case 2:
            return 'Selasa';
        case 3:
            return 'Rabu';
        case 4:
            return 'Kamis';
        case 5:
            return 'Jumat';
        case 6:
            return 'Sabtu';
        case 7:
            return 'Minggu';
        default:
            return `Hari ${day}`;
    }
}

export function labelPresensi(status: string): string {
    switch (status) {
        case 'hadir':
            return 'Hadir';
        case 'izin':
            return 'Izin';
        case 'sakit':
            return 'Sakit';
        case 'alfa':
            return 'Alfa';
        default:
            return status;
    }
}

export function tonePresensi(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'hadir':
            return 'success';
        case 'izin':
            return 'info';
        case 'sakit':
            return 'warning';
        case 'alfa':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelStatusPengumpulan(status: string): string {
    switch (status) {
        case 'dikumpulkan':
            return 'Sudah Dikumpulkan';
        case 'dinilai':
            return 'Sudah Dinilai';
        case 'perlu_perbaikan':
            return 'Perlu Perbaikan';
        default:
            return status;
    }
}

export function toneStatusPengumpulan(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'dinilai':
            return 'success';
        case 'dikumpulkan':
            return 'info';
        case 'perlu_perbaikan':
            return 'warning';
        default:
            return 'neutral';
    }
}

export function labelVerifikasiDokumen(status: string): string {
    switch (status) {
        case 'valid':
            return 'Valid';
        case 'perlu_revisi':
            return 'Perlu Revisi';
        case 'menunggu':
            return 'Menunggu Pemeriksaan';
        default:
            return status;
    }
}

export function labelStatusKepegawaian(status: string): string {
    switch (status) {
        case 'tetap_yayasan':
            return 'Tutor Tetap Yayasan';
        case 'honorer':
            return 'Tutor Honorer';
        case 'mitra_instruktur':
            return 'Mitra / Instruktur Praktisi';
        default:
            return status;
    }
}

export function labelKondisiEkonomi(condition: string): string {
    switch (condition) {
        case 'umum':
            return 'Reguler / Umum';
        case 'yatim_piatu':
            return 'Yatim / Piatu (Prioritas Beasiswa)';
        case 'dhuafa':
            return 'Keluarga Dhuafa (Prioritas Keringanan)';
        case 'penerima_bansos':
            return 'Penerima Bansos / KIP / PKH';
        default:
            return condition;
    }
}

export function labelJalurPendaftar(type: string): string {
    switch (type) {
        case 'reguler':
            return 'Reguler / Baru';
        case 'pindahan':
            return 'Pindahan Sekolah Formal/PKBM';
        case 'putus_sekolah':
            return 'Kembali Belajar / Putus Sekolah';
        default:
            return type;
    }
}

export function labelKategoriMapel(category: string): string {
    switch (category) {
        case 'umum':
            return 'Mata Pelajaran Umum';
        case 'pemberdayaan':
            return 'Pemberdayaan';
        case 'keterampilan':
            return 'Keterampilan';
        case 'keaksaraan':
            return 'Keaksaraan';
        default:
            return category;
    }
}

export function labelStatusRapor(status: string): string {
    switch (status) {
        case 'draft':
            return 'Draft';
        case 'terbit':
            return 'Terbit Resmi';
        case 'dicabut':
            return 'Dicabut';
        case 'belum_dikompilasi':
            return 'Belum Dikompilasi';
        default:
            return status;
    }
}

export function toneStatusRapor(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'terbit':
            return 'success';
        case 'draft':
            return 'warning';
        case 'dicabut':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelKeputusanRapor(decision: string | null | undefined): string {
    switch (decision) {
        case 'lanjut_semester':
            return 'Melanjutkan ke Semester Berikutnya';
        case 'naik_fase':
            return 'Naik Tingkatan / Fase';
        case 'lulus':
            return 'Lulus Pendidikan Kesetaraan';
        case 'belum_tuntas':
            return 'Perlu Pendampingan Ketuntasan SKK';
        default:
            return 'Belum Ditetapkan';
    }
}

export function tonePredikat(predicate: string | null | undefined): NonNullable<BadgeProps['tone']> {
    switch (predicate) {
        case 'A':
            return 'success';
        case 'B':
            return 'primary';
        case 'C':
            return 'warning';
        case 'D':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelStatusTagihan(status: string): string {
    switch (status) {
        case 'belum_bayar':
            return 'Belum Dibayar';
        case 'sebagian':
            return 'Dibayar Sebagian';
        case 'lunas':
            return 'Lunas';
        case 'bebas_biaya':
            return 'Bebas Biaya (Beasiswa)';
        case 'dibatalkan':
            return 'Dibatalkan';
        default:
            return status;
    }
}

export function toneStatusTagihan(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'lunas':
            return 'success';
        case 'bebas_biaya':
            return 'primary';
        case 'sebagian':
            return 'info';
        case 'belum_bayar':
            return 'warning';
        case 'dibatalkan':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelStatusPembayaran(status: string): string {
    switch (status) {
        case 'menunggu_verifikasi':
            return 'Menunggu Verifikasi';
        case 'sah':
            return 'Sah / Terverifikasi';
        case 'ditolak':
            return 'Ditolak';
        case 'dibatalkan':
            return 'Dibatalkan (Reversal)';
        default:
            return status;
    }
}

export function toneStatusPembayaran(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'sah':
            return 'success';
        case 'menunggu_verifikasi':
            return 'warning';
        case 'ditolak':
        case 'dibatalkan':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelMetodeBayar(method: string): string {
    switch (method) {
        case 'tunai':
            return 'Tunai';
        case 'transfer_bank':
            return 'Transfer Bank';
        case 'qris':
            return 'QRIS';
        default:
            return method;
    }
}

export function labelTipePotongan(type: string, value: number): string {
    switch (type) {
        case 'pembebasan_penuh':
            return 'Bebas Biaya Penuh (100%)';
        case 'persentase':
            return `Potongan ${value}%`;
        case 'nominal_tetap':
            return `Potongan ${formatRupiah(value)}`;
        default:
            return type;
    }
}

export function labelKategoriBeasiswaInternal(category: string): string {
    switch (category) {
        case 'yatim_piatu':
            return 'Yatim / Piatu';
        case 'dhuafa':
            return 'Keluarga Dhuafa';
        case 'penerima_bansos':
            return 'Penerima Bansos / KIP / PKH';
        case 'prestasi_akademik':
            return 'Prestasi Akademik / Keterampilan';
        case 'subsidi_silang_lembaga':
            return 'Subsidi Silang Lembaga';
        default:
            return category;
    }
}

export function labelPosJuknisBop(category: string): string {
    switch (category) {
        case 'standar_isi_kurikulum':
            return 'Pengembangan Kurikulum & Perpustakaan';
        case 'penyelenggaraan_pembelajaran':
            return 'Penyelenggaraan Pembelajaran & Tutorial';
        case 'evaluasi_upk':
            return 'Evaluasi Pembelajaran, e-Rapor & UPK';
        case 'sarana_tbm_praktik':
            return 'Sarana Belajar, Praktik Keterampilan & TBM';
        case 'daya_jasa_pelaporan':
            return 'Langganan Daya/Jasa & Administrasi Dapodik';
        default:
            return category;
    }
}

export function labelJenisSurat(type: string): string {
    switch (type) {
        case 'aktif_belajar':
            return 'Surat Keterangan Aktif Belajar';
        case 'mutasi_pindah':
            return 'Surat Keterangan Mutasi / Pindah';
        case 'tugas_tutor':
            return 'Surat Tugas Pendidik / Tutor';
        case 'undangan_resmi':
            return 'Surat Undangan Resmi PKBM';
        case 'keterangan_lulus':
            return 'Surat Keterangan Kelulusan / Pengantar SKL';
        default:
            return type;
    }
}

export function labelStatusPengajuanSurat(status: string): string {
    switch (status) {
        case 'diajukan':
            return 'Menunggu Verifikasi TU';
        case 'disetujui':
            return 'Disetujui & Terbit';
        case 'ditolak':
            return 'Ditolak';
        default:
            return status;
    }
}

export function toneStatusPengajuanSurat(status: string): NonNullable<BadgeProps['tone']> {
    switch (status) {
        case 'disetujui':
            return 'success';
        case 'diajukan':
            return 'warning';
        case 'ditolak':
            return 'danger';
        default:
            return 'neutral';
    }
}

export function labelAktivitasAlumni(status: string): string {
    switch (status) {
        case 'lanjut_pendidikan':
            return 'Melanjutkan Pendidikan / Kuliah';
        case 'bekerja':
            return 'Bekerja / Karyawan';
        case 'wirausaha':
            return 'Wirausaha / UMKM Mandiri';
        case 'mencari_kerja':
            return 'Persiapan / Mencari Kerja';
        case 'lainnya':
            return 'Kegiatan Keluarga / Sosial';
        default:
            return status;
    }
}

export function labelRelevansiKeterampilan(relevance: string): string {
    switch (relevance) {
        case 'sangat_relevan':
            return 'Sangat Relevan';
        case 'relevan':
            return 'Relevan';
        case 'cukup_relevan':
            return 'Cukup Relevan';
        case 'tidak_relevan':
            return 'Belum Relevan';
        default:
            return relevance;
    }
}

export function labelRentangPenghasilan(bracket: string | null | undefined): string {
    switch (bracket) {
        case 'belum_berpenghasilan':
            return 'Belum Berpenghasilan (Pelajar/Mahasiswa)';
        case 'kurang_2jt':
            return '< Rp 2.000.000 / bulan';
        case '2jt_4jt':
            return 'Rp 2.000.000 – Rp 4.000.000 / bulan';
        case '4jt_7jt':
            return 'Rp 4.000.000 – Rp 7.000.000 / bulan';
        case 'diatas_7jt':
            return '> Rp 7.000.000 / bulan';
        default:
            return '-';
    }
}

export function whatsappUrl(number: string | null | undefined, text?: string): string {
    const cleaned = (number ?? '').replace(/\D+/g, '');
    const normalized = cleaned.startsWith('0') ? `62${cleaned.slice(1)}` : cleaned;
    const base = `https://wa.me/${normalized}`;

    return text ? `${base}?text=${encodeURIComponent(text)}` : base;
}

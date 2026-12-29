import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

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

export function whatsappUrl(number: string | null | undefined, text?: string): string {
    const cleaned = (number ?? '').replace(/\D+/g, '');
    const normalized = cleaned.startsWith('0') ? `62${cleaned.slice(1)}` : cleaned;
    const base = `https://wa.me/${normalized}`;

    return text ? `${base}?text=${encodeURIComponent(text)}` : base;
}

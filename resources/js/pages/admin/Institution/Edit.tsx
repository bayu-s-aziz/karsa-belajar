import { useForm } from '@inertiajs/react';
import * as Tabs from '@radix-ui/react-tabs';
import { FileText, Lock, Plus, Save, Trash2 } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';

interface InstitutionEditProps {
    canEdit: boolean;
    canManageOfficialSeals: boolean;
    profile: {
        id: number;
        name: string;
        short_name: string;
        tagline: string;
        npsn: string;
        sk_pendirian_number: string;
        sk_pendirian_date: string;
        operational_permit_number: string;
        operational_permit_valid_until: string;
        accreditation_grade: string;
        accreditation_sk_number: string;
        accreditation_valid_until: string;
        headmaster_name: string;
        headmaster_nip_nuptk: string;
        treasurer_name: string;
        operator_name: string;
        history_html: string;
        vision_text: string;
        missions_json: string[];
        address: string;
        village: string;
        district: string;
        city: string;
        province: string;
        postal_code: string;
        latitude: string;
        longitude: string;
        map_embed_url: string;
        phone: string;
        whatsapp_number: string;
        email: string;
        service_hours: string;
        letterhead_institution_parent: string;
        letterhead_subtitle: string;
        letterhead_footer_text: string;
        logo_url: string | null;
        hero_title: string;
        hero_subtitle: string;
        hero_banner_url: string | null;
        headmaster_signature_signed_url: string | null;
        institution_stamp_signed_url: string | null;
        ppdb_is_open: boolean;
        ppdb_active_wave_label: string;
        ppdb_period_label: string;
        ppdb_information_html: string;
        seo_default_title: string;
        seo_default_description: string;
    };
}

export default function InstitutionEdit({
    canEdit,
    canManageOfficialSeals,
    profile,
}: InstitutionEditProps) {
    const form = useForm<{
        name: string;
        short_name: string;
        tagline: string;
        npsn: string;
        sk_pendirian_number: string;
        sk_pendirian_date: string;
        operational_permit_number: string;
        operational_permit_valid_until: string;
        accreditation_grade: string;
        accreditation_sk_number: string;
        accreditation_valid_until: string;
        headmaster_name: string;
        headmaster_nip_nuptk: string;
        treasurer_name: string;
        operator_name: string;
        history_html: string;
        vision_text: string;
        missions_json: string[];
        address: string;
        village: string;
        district: string;
        city: string;
        province: string;
        postal_code: string;
        latitude: string;
        longitude: string;
        map_embed_url: string;
        phone: string;
        whatsapp_number: string;
        email: string;
        service_hours: string;
        letterhead_institution_parent: string;
        letterhead_subtitle: string;
        letterhead_footer_text: string;
        hero_title: string;
        hero_subtitle: string;
        ppdb_is_open: boolean;
        ppdb_active_wave_label: string;
        ppdb_period_label: string;
        ppdb_information_html: string;
        seo_default_title: string;
        seo_default_description: string;
        logo_file: File | null;
        hero_banner_file: File | null;
        headmaster_signature_file: File | null;
        institution_stamp_file: File | null;
    }>({
        name: profile.name,
        short_name: profile.short_name,
        tagline: profile.tagline,
        npsn: profile.npsn,
        sk_pendirian_number: profile.sk_pendirian_number,
        sk_pendirian_date: profile.sk_pendirian_date,
        operational_permit_number: profile.operational_permit_number,
        operational_permit_valid_until: profile.operational_permit_valid_until,
        accreditation_grade: profile.accreditation_grade,
        accreditation_sk_number: profile.accreditation_sk_number,
        accreditation_valid_until: profile.accreditation_valid_until,
        headmaster_name: profile.headmaster_name,
        headmaster_nip_nuptk: profile.headmaster_nip_nuptk,
        treasurer_name: profile.treasurer_name,
        operator_name: profile.operator_name,
        history_html: profile.history_html,
        vision_text: profile.vision_text,
        missions_json: profile.missions_json.length > 0 ? profile.missions_json : [''],
        address: profile.address,
        village: profile.village,
        district: profile.district,
        city: profile.city,
        province: profile.province,
        postal_code: profile.postal_code,
        latitude: profile.latitude,
        longitude: profile.longitude,
        map_embed_url: profile.map_embed_url,
        phone: profile.phone,
        whatsapp_number: profile.whatsapp_number,
        email: profile.email,
        service_hours: profile.service_hours,
        letterhead_institution_parent: profile.letterhead_institution_parent,
        letterhead_subtitle: profile.letterhead_subtitle,
        letterhead_footer_text: profile.letterhead_footer_text,
        hero_title: profile.hero_title,
        hero_subtitle: profile.hero_subtitle,
        ppdb_is_open: profile.ppdb_is_open,
        ppdb_active_wave_label: profile.ppdb_active_wave_label,
        ppdb_period_label: profile.ppdb_period_label,
        ppdb_information_html: profile.ppdb_information_html,
        seo_default_title: profile.seo_default_title,
        seo_default_description: profile.seo_default_description,
        logo_file: null,
        hero_banner_file: null,
        headmaster_signature_file: null,
        institution_stamp_file: null,
    });

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        form.post('/admin/profil-lembaga', {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    const updateMission = (index: number, value: string): void => {
        const next = [...form.data.missions_json];
        next[index] = value;
        form.setData('missions_json', next);
    };

    return (
        <AdminLayout>
            <SeoHead title="Profil & Legalitas Lembaga" />

            <form onSubmit={handleSubmit} className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Profil Lembaga, Legalitas &amp; Kop Resmi</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Seluruh perubahan langsung disinkronkan ke Website Publik dan template dokumen PDF resmi.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href="/admin/profil-lembaga/contoh-kop-pdf" target="_blank" rel="noopener noreferrer">
                                <FileText className="h-4 w-4" aria-hidden="true" />
                                Pratinjau PDF Kop Resmi
                            </a>
                        </Button>
                        {canEdit && (
                            <Button type="submit" size="sm" disabled={form.processing}>
                                <Save className="h-4 w-4" aria-hidden="true" />
                                {form.processing ? 'Menyimpan...' : 'Simpan Semua Pengaturan'}
                            </Button>
                        )}
                    </div>
                </div>

                <Tabs.Root defaultValue="legalitas" className="space-y-4">
                    <Tabs.List className="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                        {(
                            [
                                ['legalitas', 'Identitas & Legalitas'],
                                ['profil', 'Sejarah, Visi & Misi'],
                                ['kontak', 'Kontak & Lokasi'],
                                ['publik', 'Hero Website & PPDB'],
                                ['kop', 'Kop Surat & TTD Privat'],
                            ] as const
                        ).map(([value, label]) => (
                            <Tabs.Trigger
                                key={value}
                                value={value}
                                className="rounded-lg px-3.5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 data-[state=active]:bg-[#14533D] data-[state=active]:text-white"
                            >
                                {label}
                            </Tabs.Trigger>
                        ))}
                    </Tabs.List>

                    <Tabs.Content value="legalitas">
                        <Card className="p-6 grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="name" required>Nama Resmi PKBM</FieldLabel>
                                <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} disabled={!canEdit} required />
                                <FieldError message={form.errors.name} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="short_name" required>Nama Singkat / Merek Tampil</FieldLabel>
                                <Input id="short_name" value={form.data.short_name} onChange={(e) => form.setData('short_name', e.target.value)} disabled={!canEdit} required />
                                <FieldError message={form.errors.short_name} />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="tagline">Semboyan / Tagline</FieldLabel>
                                <Input id="tagline" value={form.data.tagline} onChange={(e) => form.setData('tagline', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="npsn" required>NPSN (8 Karakter)</FieldLabel>
                                <Input id="npsn" value={form.data.npsn} onChange={(e) => form.setData('npsn', e.target.value)} className="font-mono" disabled={!canEdit} required />
                                <FieldError message={form.errors.npsn} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="accreditation_grade" required>Peringkat Akreditasi BAN-PDM</FieldLabel>
                                <SelectNative id="accreditation_grade" value={form.data.accreditation_grade} onChange={(e) => form.setData('accreditation_grade', e.target.value)} disabled={!canEdit}>
                                    <option value="A">Peringkat A</option>
                                    <option value="B">Peringkat B</option>
                                    <option value="C">Peringkat C</option>
                                    <option value="Belum Terakreditasi">Belum Terakreditasi</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="accreditation_sk_number">Nomor SK Akreditasi</FieldLabel>
                                <Input id="accreditation_sk_number" value={form.data.accreditation_sk_number} onChange={(e) => form.setData('accreditation_sk_number', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="accreditation_valid_until">Masa Berlaku Akreditasi</FieldLabel>
                                <Input id="accreditation_valid_until" type="date" value={form.data.accreditation_valid_until} onChange={(e) => form.setData('accreditation_valid_until', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="sk_pendirian_number">Nomor SK Pendirian</FieldLabel>
                                <Input id="sk_pendirian_number" value={form.data.sk_pendirian_number} onChange={(e) => form.setData('sk_pendirian_number', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="sk_pendirian_date">Tanggal SK Pendirian</FieldLabel>
                                <Input id="sk_pendirian_date" type="date" value={form.data.sk_pendirian_date} onChange={(e) => form.setData('sk_pendirian_date', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="operational_permit_number">Nomor Izin Operasional</FieldLabel>
                                <Input id="operational_permit_number" value={form.data.operational_permit_number} onChange={(e) => form.setData('operational_permit_number', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="operational_permit_valid_until">Masa Berlaku Izin Operasional</FieldLabel>
                                <Input id="operational_permit_valid_until" type="date" value={form.data.operational_permit_valid_until} onChange={(e) => form.setData('operational_permit_valid_until', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="headmaster_name" required>Nama Ketua PKBM</FieldLabel>
                                <Input id="headmaster_name" value={form.data.headmaster_name} onChange={(e) => form.setData('headmaster_name', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="headmaster_nip_nuptk">NUPTK / NIP Ketua PKBM</FieldLabel>
                                <Input id="headmaster_nip_nuptk" value={form.data.headmaster_nip_nuptk} onChange={(e) => form.setData('headmaster_nip_nuptk', e.target.value)} className="font-mono" disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="operator_name">Nama Operator Dapodik</FieldLabel>
                                <Input id="operator_name" value={form.data.operator_name} onChange={(e) => form.setData('operator_name', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="treasurer_name">Nama Bendahara</FieldLabel>
                                <Input id="treasurer_name" value={form.data.treasurer_name} onChange={(e) => form.setData('treasurer_name', e.target.value)} disabled={!canEdit} />
                            </div>
                        </Card>
                    </Tabs.Content>

                    <Tabs.Content value="profil">
                        <Card className="p-6 space-y-5">
                            <div>
                                <FieldLabel htmlFor="vision_text">Visi Lembaga</FieldLabel>
                                <Textarea id="vision_text" rows={3} value={form.data.vision_text} onChange={(e) => form.setData('vision_text', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <div className="flex items-center justify-between mb-2">
                                    <FieldLabel className="mb-0">Daftar Misi Lembaga</FieldLabel>
                                    {canEdit && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => form.setData('missions_json', [...form.data.missions_json, ''])}
                                        >
                                            <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                                            Tambah Misi
                                        </Button>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    {form.data.missions_json.map((mission, idx) => (
                                        <div key={idx} className="flex items-center gap-2">
                                            <Input
                                                value={mission}
                                                onChange={(e) => updateMission(idx, e.target.value)}
                                                disabled={!canEdit}
                                                placeholder={`Butir misi ke-${idx + 1}`}
                                            />
                                            {canEdit && form.data.missions_json.length > 1 && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="Hapus misi"
                                                    onClick={() =>
                                                        form.setData(
                                                            'missions_json',
                                                            form.data.missions_json.filter((_, i) => i !== idx),
                                                        )
                                                    }
                                                >
                                                    <Trash2 className="h-4 w-4 text-red-600" aria-hidden="true" />
                                                </Button>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </div>
                            <div>
                                <FieldLabel htmlFor="history_html">Sejarah Lembaga (HTML Editorial Aman)</FieldLabel>
                                <Textarea id="history_html" rows={6} value={form.data.history_html} onChange={(e) => form.setData('history_html', e.target.value)} disabled={!canEdit} />
                            </div>
                        </Card>
                    </Tabs.Content>

                    <Tabs.Content value="kontak">
                        <Card className="p-6 grid gap-4 sm:grid-cols-2">
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="address" required>Alamat Jalan</FieldLabel>
                                <Input id="address" value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="village">Kelurahan / Desa</FieldLabel>
                                <Input id="village" value={form.data.village} onChange={(e) => form.setData('village', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="district">Kecamatan</FieldLabel>
                                <Input id="district" value={form.data.district} onChange={(e) => form.setData('district', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="city" required>Kabupaten / Kota</FieldLabel>
                                <Input id="city" value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="province" required>Provinsi</FieldLabel>
                                <Input id="province" value={form.data.province} onChange={(e) => form.setData('province', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="phone" required>Telepon Kantor</FieldLabel>
                                <Input id="phone" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="whatsapp_number" required>Nomor WhatsApp Resmi (Format 628...)</FieldLabel>
                                <Input id="whatsapp_number" value={form.data.whatsapp_number} onChange={(e) => form.setData('whatsapp_number', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="email" required>Surel Resmi</FieldLabel>
                                <Input id="email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="service_hours" required>Jam Layanan Sekretariat</FieldLabel>
                                <Input id="service_hours" value={form.data.service_hours} onChange={(e) => form.setData('service_hours', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="map_embed_url">Tautan Sematan Peta (Embed URL)</FieldLabel>
                                <Input id="map_embed_url" value={form.data.map_embed_url} onChange={(e) => form.setData('map_embed_url', e.target.value)} disabled={!canEdit} />
                            </div>
                        </Card>
                    </Tabs.Content>

                    <Tabs.Content value="publik">
                        <Card className="p-6 grid gap-4 sm:grid-cols-2">
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="hero_title" required>Judul Utama Hero Beranda</FieldLabel>
                                <Input id="hero_title" value={form.data.hero_title} onChange={(e) => form.setData('hero_title', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="hero_subtitle" required>Subjudul Hero Beranda</FieldLabel>
                                <Textarea id="hero_subtitle" rows={3} value={form.data.hero_subtitle} onChange={(e) => form.setData('hero_subtitle', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="ppdb_is_open">Status Gelombang PPDB di Website</FieldLabel>
                                <label className="mt-2 inline-flex items-center gap-2.5 text-sm font-medium text-slate-800">
                                    <input
                                        id="ppdb_is_open"
                                        type="checkbox"
                                        checked={form.data.ppdb_is_open}
                                        onChange={(e) => form.setData('ppdb_is_open', e.target.checked)}
                                        disabled={!canEdit}
                                        className="h-4 w-4 rounded border-slate-300 text-[#14533D]"
                                    />
                                    Tampilkan Status PPDB Dibuka
                                </label>
                            </div>
                            <div>
                                <FieldLabel htmlFor="ppdb_active_wave_label" required>Label Gelombang PPDB Aktif</FieldLabel>
                                <Input id="ppdb_active_wave_label" value={form.data.ppdb_active_wave_label} onChange={(e) => form.setData('ppdb_active_wave_label', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="ppdb_period_label">Periode Tanggal PPDB</FieldLabel>
                                <Input id="ppdb_period_label" value={form.data.ppdb_period_label} onChange={(e) => form.setData('ppdb_period_label', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="hero_banner_file">Ganti Gambar Banner Hero (Disk Publik)</FieldLabel>
                                <Input
                                    id="hero_banner_file"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    disabled={!canEdit}
                                    onChange={(e) => form.setData('hero_banner_file', e.target.files?.[0] ?? null)}
                                />
                            </div>
                            <div className="sm:col-span-2">
                                <FieldLabel htmlFor="ppdb_information_html">Pengumuman / Informasi PPDB</FieldLabel>
                                <Textarea id="ppdb_information_html" rows={4} value={form.data.ppdb_information_html} onChange={(e) => form.setData('ppdb_information_html', e.target.value)} disabled={!canEdit} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="seo_default_title" required>Meta Title SEO Default</FieldLabel>
                                <Input id="seo_default_title" value={form.data.seo_default_title} onChange={(e) => form.setData('seo_default_title', e.target.value)} disabled={!canEdit} required />
                            </div>
                            <div>
                                <FieldLabel htmlFor="seo_default_description" required>Meta Description SEO Default</FieldLabel>
                                <Input id="seo_default_description" value={form.data.seo_default_description} onChange={(e) => form.setData('seo_default_description', e.target.value)} disabled={!canEdit} required />
                            </div>
                        </Card>
                    </Tabs.Content>

                    <Tabs.Content value="kop">
                        <Card className="p-6 space-y-6">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="letterhead_institution_parent">Baris Induk Kop Surat (Yayasan / Dinas)</FieldLabel>
                                    <Input id="letterhead_institution_parent" value={form.data.letterhead_institution_parent} onChange={(e) => form.setData('letterhead_institution_parent', e.target.value)} disabled={!canEdit} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="letterhead_subtitle">Subjudul Kop Surat</FieldLabel>
                                    <Input id="letterhead_subtitle" value={form.data.letterhead_subtitle} onChange={(e) => form.setData('letterhead_subtitle', e.target.value)} disabled={!canEdit} />
                                </div>
                                <div className="sm:col-span-2">
                                    <FieldLabel htmlFor="letterhead_footer_text">Catatan Kaki Dokumen PDF</FieldLabel>
                                    <Input id="letterhead_footer_text" value={form.data.letterhead_footer_text} onChange={(e) => form.setData('letterhead_footer_text', e.target.value)} disabled={!canEdit} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="logo_file">Logo Lembaga (Disk Publik)</FieldLabel>
                                    <Input
                                        id="logo_file"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        disabled={!canEdit}
                                        onChange={(e) => form.setData('logo_file', e.target.files?.[0] ?? null)}
                                    />
                                    {profile.logo_url && (
                                        <img src={profile.logo_url} alt="Logo lembaga saat ini" className="mt-3 h-16 w-16 rounded border border-slate-200 object-contain p-1" />
                                    )}
                                </div>
                            </div>

                            <div className="rounded-xl border border-amber-200 bg-amber-50/50 p-5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 text-sm font-bold text-slate-900">
                                        <Lock className="h-4 w-4 text-[#B85D19]" aria-hidden="true" />
                                        Aset Pengesahan PDF (Penyimpanan Privat — Temporary Signed URL)
                                    </div>
                                    <Badge tone="warning">Disk Privat storage/app/private</Badge>
                                </div>
                                <p className="mt-1 text-xs text-slate-600">
                                    Berkas tanda tangan Ketua PKBM dan stempel resmi tidak pernah diletakkan di direktori publik dan hanya dapat diakses pejabat berwenang melalui tautan bertanda tangan berbatas waktu.
                                </p>

                                <div className="mt-4 grid gap-5 sm:grid-cols-2">
                                    <div className="rounded-lg border border-slate-200 bg-white p-4">
                                        <FieldLabel htmlFor="headmaster_signature_file">Tanda Tangan Ketua PKBM (PNG Transparan)</FieldLabel>
                                        {canManageOfficialSeals ? (
                                            <Input
                                                id="headmaster_signature_file"
                                                type="file"
                                                accept="image/png,image/webp"
                                                onChange={(e) => form.setData('headmaster_signature_file', e.target.files?.[0] ?? null)}
                                            />
                                        ) : (
                                            <p className="text-xs text-slate-500">Hanya Ketua PKBM yang dapat mengganti tanda tangan resmi.</p>
                                        )}
                                        {profile.headmaster_signature_signed_url && (
                                            <div className="mt-3 rounded border border-dashed border-slate-200 bg-slate-50 p-3">
                                                <img
                                                    src={profile.headmaster_signature_signed_url}
                                                    alt="Pratinjau tanda tangan Ketua PKBM"
                                                    className="h-16 object-contain"
                                                />
                                            </div>
                                        )}
                                    </div>

                                    <div className="rounded-lg border border-slate-200 bg-white p-4">
                                        <FieldLabel htmlFor="institution_stamp_file">Stempel Resmi Lembaga (PNG Transparan)</FieldLabel>
                                        {canManageOfficialSeals ? (
                                            <Input
                                                id="institution_stamp_file"
                                                type="file"
                                                accept="image/png,image/webp"
                                                onChange={(e) => form.setData('institution_stamp_file', e.target.files?.[0] ?? null)}
                                            />
                                        ) : (
                                            <p className="text-xs text-slate-500">Hanya Ketua PKBM yang dapat mengganti stempel resmi.</p>
                                        )}
                                        {profile.institution_stamp_signed_url && (
                                            <div className="mt-3 rounded border border-dashed border-slate-200 bg-slate-50 p-3">
                                                <img
                                                    src={profile.institution_stamp_signed_url}
                                                    alt="Pratinjau stempel lembaga"
                                                    className="h-16 object-contain"
                                                />
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </Card>
                    </Tabs.Content>
                </Tabs.Root>
            </form>
        </AdminLayout>
    );
}

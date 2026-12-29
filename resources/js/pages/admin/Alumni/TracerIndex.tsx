import { router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Globe,
    PencilLine,
    Search,
    TrendingUp,
} from 'lucide-react';
import { useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { EmptyState, PaginationNav, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { AdminLayout } from '@/layouts/WorkspaceLayout';
import {
    labelAktivitasAlumni,
    labelRelevansiKeterampilan,
    labelRentangPenghasilan,
} from '@/lib/utils';
import type { Paginated } from '@/types';

interface AlumniTracerData {
    id: number;
    graduation_year: number;
    activity_status: string;
    destination_institution: string | null;
    position_or_major: string | null;
    city: string | null;
    skill_relevance: string;
    income_bracket: string | null;
    contact_phone: string | null;
    testimonial_quote: string | null;
    is_featured_testimonial: boolean;
    testimonial_published: boolean;
    recorded_at: string | null;
}

interface AlumniRow {
    id: number;
    nis_local: string;
    nisn: string | null;
    full_name: string;
    phone: string | null;
    program_name: string;
    graduation_date: string | null;
    skl_number: string | null;
    diploma_serial_number: string | null;
    tracer: AlumniTracerData | null;
}

interface Props {
    canManage: boolean;
    filters: {
        aktivitas: string;
        program: string | number;
        cari: string;
    };
    summary: {
        total_alumni: number;
        tracked_count: number;
        response_rate: number;
        featured_testimonials_count: number;
        relevant_skills_count: number;
    };
    distribution: Array<{
        status: string;
        label: string;
        count: number;
    }>;
    programs: Array<{ id: number; name: string }>;
    alumni: Paginated<AlumniRow>;
}

export default function AdminAlumniTracerIndex({
    canManage,
    filters,
    summary,
    distribution,
    programs,
    alumni,
}: Props) {
    const [searchText, setSearchText] = useState(filters.cari);
    const [activityFilter, setActivityFilter] = useState(filters.aktivitas);
    const [programFilter, setProgramFilter] = useState(String(filters.program || ''));
    const [editTarget, setEditTarget] = useState<AlumniRow | null>(null);

    const form = useForm({
        graduation_year: new Date().getFullYear(),
        activity_status: 'bekerja',
        destination_institution: '',
        position_or_major: '',
        city: '',
        skill_relevance: 'sangat_relevan',
        income_bracket: '2jt_4jt',
        contact_phone: '',
        testimonial_quote: '',
        publish_to_website: false,
    });

    const applyFilter = (e: React.FormEvent): void => {
        e.preventDefault();
        router.get(
            '/admin/alumni-tracer',
            { aktivitas: activityFilter, program: programFilter, cari: searchText },
            { preserveState: true, replace: true },
        );
    };

    const openEdit = (row: AlumniRow): void => {
        const defaultYear = row.tracer?.graduation_year
            ?? (row.graduation_date ? Number(row.graduation_date.slice(0, 4)) : new Date().getFullYear());

        form.setData({
            graduation_year: defaultYear,
            activity_status: row.tracer?.activity_status ?? 'bekerja',
            destination_institution: row.tracer?.destination_institution ?? '',
            position_or_major: row.tracer?.position_or_major ?? '',
            city: row.tracer?.city ?? '',
            skill_relevance: row.tracer?.skill_relevance ?? 'sangat_relevan',
            income_bracket: row.tracer?.income_bracket ?? '2jt_4jt',
            contact_phone: row.tracer?.contact_phone ?? row.phone ?? '',
            testimonial_quote: row.tracer?.testimonial_quote ?? '',
            publish_to_website: Boolean(row.tracer?.is_featured_testimonial),
        });
        form.clearErrors();
        setEditTarget(row);
    };

    const submitTracer = (e: React.FormEvent): void => {
        e.preventDefault();
        if (!editTarget) {
            return;
        }
        form.post(`/admin/alumni-tracer/${editTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditTarget(null),
        });
    };

    return (
        <AdminLayout>
            <SeoHead title="Alumni & Tracer Study" />

            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-slate-900">Basis Data Alumni &amp; Tracer Study</h1>
                    <p className="mt-1 text-sm text-slate-600">
                        Pelacakan lulusan Pendidikan Kesetaraan (lanjut studi, bekerja, wirausaha) serta kurasi testimoni alumni untuk Website Publik.
                    </p>
                </div>

                {/* Summary KPIs */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Total Alumni Lulusan</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.total_alumni}
                        </p>
                        <p className="text-xs text-slate-500">Tercatat pada Buku Induk</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Alumni Terlacak Tracer</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#14533D] tabular-nums">
                            {summary.tracked_count}{' '}
                            <span className="text-sm font-semibold text-slate-500">({summary.response_rate}%)</span>
                        </p>
                        <p className="text-xs text-slate-500">Tingkat respons tracer study</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Keterampilan Relevan</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-slate-900 tabular-nums">
                            {summary.relevant_skills_count}
                        </p>
                        <p className="text-xs text-slate-500">Sangat relevan / relevan di dunia kerja</p>
                    </Card>
                    <Card className="p-4">
                        <p className="text-xs font-semibold text-slate-500">Testimoni Tayang Web</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#B85D19] tabular-nums">
                            {summary.featured_testimonials_count}
                        </p>
                        <p className="text-xs text-slate-500">Terkurasi tampil di Beranda (/)</p>
                    </Card>
                </div>

                {/* Recharts Distribution */}
                <Card className="p-6">
                    <div className="flex items-center gap-2">
                        <TrendingUp className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                        <h2 className="text-base font-bold text-slate-900">Sebaran Aktivitas Lulusan Pasca-PKBM</h2>
                    </div>
                    <p className="mt-0.5 text-xs text-slate-500">
                        Agrerasi nyata dari data Tracer Study untuk evaluasi mutu dan dokumen Akreditasi BAN-PDM.
                    </p>
                    <div className="mt-4 h-64 w-full">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={distribution} margin={{ top: 8, right: 16, left: -12, bottom: 8 }}>
                                <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                                <XAxis dataKey="label" tick={{ fontSize: 11, fill: '#475569' }} />
                                <YAxis allowDecimals={false} tick={{ fontSize: 12, fill: '#475569' }} />
                                <Tooltip />
                                <Bar dataKey="count" name="Jumlah Alumni" fill="#14533D" radius={[4, 4, 0, 0]} />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </Card>

                {/* Filter & Table */}
                <Card className="p-5 space-y-4">
                    <form onSubmit={applyFilter} className="grid gap-3 md:grid-cols-12">
                        <div className="md:col-span-5">
                            <div className="relative">
                                <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                <Input
                                    value={searchText}
                                    onChange={(e) => setSearchText(e.target.value)}
                                    placeholder="Cari nama alumni, NIS, kampus, tempat kerja, atau kota..."
                                    className="pl-9"
                                    aria-label="Cari alumni"
                                />
                            </div>
                        </div>
                        <div className="md:col-span-3">
                            <SelectNative
                                value={activityFilter}
                                onChange={(e) => setActivityFilter(e.target.value)}
                                aria-label="Filter aktivitas alumni"
                            >
                                <option value="">Semua Status Tracer</option>
                                <option value="lanjut_pendidikan">Lanjut Pendidikan / Kuliah</option>
                                <option value="bekerja">Bekerja / Karyawan</option>
                                <option value="wirausaha">Wirausaha / UMKM</option>
                                <option value="mencari_kerja">Mencari Kerja</option>
                                <option value="lainnya">Lainnya</option>
                                <option value="belum_diisi">Belum Mengisi Tracer</option>
                            </SelectNative>
                        </div>
                        <div className="md:col-span-2">
                            <SelectNative
                                value={programFilter}
                                onChange={(e) => setProgramFilter(e.target.value)}
                                aria-label="Filter program kesetaraan"
                            >
                                <option value="">Semua Program</option>
                                {programs.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.name}
                                    </option>
                                ))}
                            </SelectNative>
                        </div>
                        <div className="md:col-span-2">
                            <Button type="submit" variant="secondary" className="w-full">
                                Terapkan
                            </Button>
                        </div>
                    </form>

                    {alumni.data.length === 0 ? (
                        <EmptyState
                            title="Tidak ada data alumni ditemukan"
                            description="Alumni berstatus Lulus akan tampil di sini setelah penetapan kelulusan pada modul UPK & Kelulusan."
                        />
                    ) : (
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Tabel basis data alumni dan tracer study"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[880px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th scope="col" className="px-3 py-2.5">Alumni &amp; Program</th>
                                        <th scope="col" className="px-3 py-2.5">Aktivitas Pasca-Lulus</th>
                                        <th scope="col" className="px-3 py-2.5">Instansi / Usaha</th>
                                        <th scope="col" className="px-3 py-2.5">Relevansi &amp; Web Publik</th>
                                        <th scope="col" className="px-3 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {alumni.data.map((row) => (
                                        <tr key={row.id} className="hover:bg-slate-50/70">
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-semibold text-slate-900">{row.full_name}</p>
                                                <p className="font-mono text-xs text-slate-500 tabular-nums">
                                                    NIS {row.nis_local} &bull; {row.program_name}
                                                </p>
                                                {row.skl_number && (
                                                    <p className="text-[11px] text-[#14533D]">SKL: {row.skl_number}</p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                {row.tracer ? (
                                                    <div className="space-y-1">
                                                        <Badge tone="primary">
                                                            {labelAktivitasAlumni(row.tracer.activity_status)}
                                                        </Badge>
                                                        <p className="text-xs text-slate-500">
                                                            Angkatan Lulus {row.tracer.graduation_year}
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <Badge tone="warning">Belum Terdata Tracer</Badge>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                {row.tracer ? (
                                                    <div>
                                                        <p className="font-medium text-slate-900">
                                                            {row.tracer.destination_institution || '-'}
                                                        </p>
                                                        <p className="text-xs text-slate-600">
                                                            {row.tracer.position_or_major || '-'}
                                                            {row.tracer.city ? ` • ${row.tracer.city}` : ''}
                                                        </p>
                                                        {row.tracer.income_bracket && (
                                                            <p className="text-[11px] text-slate-500">
                                                                {labelRentangPenghasilan(row.tracer.income_bracket)}
                                                            </p>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <span className="text-xs text-slate-400">-</span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top space-y-1">
                                                {row.tracer ? (
                                                    <>
                                                        <Badge tone="neutral">
                                                            {labelRelevansiKeterampilan(row.tracer.skill_relevance)}
                                                        </Badge>
                                                        {row.tracer.is_featured_testimonial && row.tracer.testimonial_published && (
                                                            <div>
                                                                <Badge tone="success">
                                                                    <Globe className="h-3 w-3" aria-hidden="true" />
                                                                    Testimoni Tayang Web
                                                                </Badge>
                                                            </div>
                                                        )}
                                                    </>
                                                ) : (
                                                    <span className="text-xs text-slate-400">-</span>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                {canManage ? (
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => openEdit(row)}
                                                    >
                                                        <PencilLine className="h-3.5 w-3.5" aria-hidden="true" />
                                                        {row.tracer ? 'Perbarui Tracer' : 'Catat Tracer'}
                                                    </Button>
                                                ) : (
                                                    <span className="text-xs text-slate-400">Hanya Baca</span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    <PaginationNav data={alumni} />
                </Card>
            </div>

            {/* Modal Tracer Study & Kurasi Testimoni */}
            <Dialog open={editTarget !== null} onOpenChange={(open) => !open && setEditTarget(null)}>
                <DialogContent
                    title={editTarget ? `Tracer Study — ${editTarget.full_name}` : 'Tracer Study Alumni'}
                    description="Catat aktivitas pasca-lulus alumni dan kurasi kutipan testimoni ke halaman Beranda Website Publik."
                >
                    <form onSubmit={submitTracer} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="activity_status" required>
                                    Status Aktivitas Saat Ini
                                </FieldLabel>
                                <SelectNative
                                    id="activity_status"
                                    value={form.data.activity_status}
                                    onChange={(e) => form.setData('activity_status', e.target.value)}
                                >
                                    <option value="lanjut_pendidikan">Melanjutkan Pendidikan / Kuliah</option>
                                    <option value="bekerja">Bekerja / Karyawan</option>
                                    <option value="wirausaha">Wirausaha / UMKM Mandiri</option>
                                    <option value="mencari_kerja">Persiapan / Mencari Kerja</option>
                                    <option value="lainnya">Kegiatan Keluarga / Sosial</option>
                                </SelectNative>
                                <FieldError message={form.errors.activity_status} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="graduation_year" required>
                                    Tahun Lulus
                                </FieldLabel>
                                <Input
                                    id="graduation_year"
                                    type="number"
                                    min={2010}
                                    max={2040}
                                    value={form.data.graduation_year}
                                    onChange={(e) => form.setData('graduation_year', Number(e.target.value))}
                                />
                                <FieldError message={form.errors.graduation_year} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="destination_institution">
                                    Nama Kampus / Perusahaan / Usaha
                                </FieldLabel>
                                <Input
                                    id="destination_institution"
                                    value={form.data.destination_institution}
                                    onChange={(e) => form.setData('destination_institution', e.target.value)}
                                    placeholder="Contoh: Universitas Terbuka / PT Nusantara Logistik"
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="position_or_major">Jurusan / Jabatan / Bidang Usaha</FieldLabel>
                                <Input
                                    id="position_or_major"
                                    value={form.data.position_or_major}
                                    onChange={(e) => form.setData('position_or_major', e.target.value)}
                                    placeholder="Contoh: S1 Manajemen / Pemilik Konveksi"
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="city">Kota Domisili</FieldLabel>
                                <Input
                                    id="city"
                                    value={form.data.city}
                                    onChange={(e) => form.setData('city', e.target.value)}
                                    placeholder="Contoh: Yogyakarta"
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="skill_relevance">Relevansi Keterampilan PKBM</FieldLabel>
                                <SelectNative
                                    id="skill_relevance"
                                    value={form.data.skill_relevance}
                                    onChange={(e) => form.setData('skill_relevance', e.target.value)}
                                >
                                    <option value="sangat_relevan">Sangat Relevan</option>
                                    <option value="relevan">Relevan</option>
                                    <option value="cukup_relevan">Cukup Relevan</option>
                                    <option value="tidak_relevan">Belum Relevan</option>
                                </SelectNative>
                            </div>
                            <div>
                                <FieldLabel htmlFor="income_bracket">Rentang Penghasilan</FieldLabel>
                                <SelectNative
                                    id="income_bracket"
                                    value={form.data.income_bracket}
                                    onChange={(e) => form.setData('income_bracket', e.target.value)}
                                >
                                    <option value="belum_berpenghasilan">Belum Berpenghasilan</option>
                                    <option value="kurang_2jt">&lt; Rp 2 Juta / bln</option>
                                    <option value="2jt_4jt">Rp 2 – 4 Juta / bln</option>
                                    <option value="4jt_7jt">Rp 4 – 7 Juta / bln</option>
                                    <option value="diatas_7jt">&gt; Rp 7 Juta / bln</option>
                                </SelectNative>
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="contact_phone">Nomor Telepon / WhatsApp Aktif</FieldLabel>
                            <Input
                                id="contact_phone"
                                value={form.data.contact_phone}
                                onChange={(e) => form.setData('contact_phone', e.target.value)}
                                placeholder="08xxxxxxxxxx"
                            />
                        </div>

                        <div>
                            <FieldLabel htmlFor="testimonial_quote">Kutipan Testimoni Alumni</FieldLabel>
                            <Textarea
                                id="testimonial_quote"
                                rows={3}
                                value={form.data.testimonial_quote}
                                onChange={(e) => form.setData('testimonial_quote', e.target.value)}
                                placeholder="Pengalaman belajar di PKBM Karsa Belajar dan dampaknya setelah lulus..."
                            />
                        </div>

                        <label className="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm cursor-pointer">
                            <input
                                type="checkbox"
                                checked={form.data.publish_to_website}
                                onChange={(e) => form.setData('publish_to_website', e.target.checked)}
                                className="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#14533D] focus:ring-[#14533D]"
                            />
                            <span>
                                <span className="font-semibold text-slate-900 flex items-center gap-1.5">
                                    <CheckCircle2 className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                                    Kurasi &amp; Tayangkan Testimoni ke Website Publik (/)
                                </span>
                                <span className="block text-xs text-slate-500 mt-0.5">
                                    Kutipan di atas akan disinkronkan ke modul Testimoni Alumni dan langsung tampil di halaman Beranda.
                                </span>
                            </span>
                        </label>

                        <div className="flex justify-end gap-2 border-t border-slate-200 pt-4">
                            <Button type="button" variant="outline" onClick={() => setEditTarget(null)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Menyimpan...' : 'Simpan Data Tracer'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    );
}

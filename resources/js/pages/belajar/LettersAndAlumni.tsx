import { router, useForm } from '@inertiajs/react';
import {
    FileDown,
    GraduationCap,
    QrCode,
    Send,
} from 'lucide-react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, SelectNative, Textarea } from '@/components/ui/form-controls';
import { Badge, Card } from '@/components/ui/primitives';
import { BelajarLayout } from '@/layouts/WorkspaceLayout';
import {
    formatTanggal,
    labelJenisSurat,
    labelStatusPengajuanSurat,
    toneStatusPengajuanSurat,
} from '@/lib/utils';

interface LinkedStudent {
    id: number;
    nis_local: string;
    full_name: string;
    status: string;
    program_name: string;
    study_group_name: string | null;
}

interface RequestItem {
    id: number;
    request_code: string;
    letter_type: string;
    purpose: string;
    destination_institution: string | null;
    notes: string | null;
    status: string;
    review_notes: string | null;
    created_at: string | null;
    reviewed_at: string | null;
    official_letter_number: string | null;
    pdf_url: string | null;
    verification_code: string | null;
    verification_url: string | null;
}

interface OfficialLetterItem {
    id: number;
    letter_number: string;
    letter_type: string;
    subject: string;
    purpose: string | null;
    issued_date: string;
    verification_code: string | null;
    verification_url: string | null;
    pdf_url: string;
}

interface AlumniTracerItem {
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
    recorded_at: string | null;
}

interface Props {
    linkedStudents: LinkedStudent[];
    selectedStudent: {
        id: number;
        nis_local: string;
        full_name: string;
        status: string;
        program_name: string;
        graduation_date: string | null;
    } | null;
    letterRequests: RequestItem[];
    officialLetters: OfficialLetterItem[];
    alumniTracer: AlumniTracerItem | null;
}

function RequestAndTracerForms({
    selectedStudent,
    alumniTracer,
}: {
    selectedStudent: NonNullable<Props['selectedStudent']>;
    alumniTracer: AlumniTracerItem | null;
}) {
    const reqForm = useForm({
        student_id: selectedStudent.id,
        letter_type: 'aktif_belajar',
        purpose: '',
        destination_institution: '',
        notes: '',
    });

    const tracerForm = useForm({
        student_id: selectedStudent.id,
        activity_status: alumniTracer?.activity_status ?? 'bekerja',
        destination_institution: alumniTracer?.destination_institution ?? '',
        position_or_major: alumniTracer?.position_or_major ?? '',
        city: alumniTracer?.city ?? '',
        skill_relevance: alumniTracer?.skill_relevance ?? 'sangat_relevan',
        income_bracket: alumniTracer?.income_bracket ?? '2jt_4jt',
        contact_phone: alumniTracer?.contact_phone ?? '',
        testimonial_quote: alumniTracer?.testimonial_quote ?? '',
    });

    const submitLetterRequest = (e: React.FormEvent): void => {
        e.preventDefault();
        reqForm.post('/belajar/persuratan/pengajuan', {
            preserveScroll: true,
            onSuccess: () => reqForm.reset('purpose', 'destination_institution', 'notes'),
        });
    };

    const submitTracer = (e: React.FormEvent): void => {
        e.preventDefault();
        tracerForm.post('/belajar/persuratan/tracer-alumni', {
            preserveScroll: true,
        });
    };

    return (
        <div className="space-y-6">
            <Card className="p-6">
                <div className="flex items-center gap-2">
                    <Send className="h-4 w-4 text-[#14533D]" aria-hidden="true" />
                    <h2 className="text-base font-bold text-slate-900">Ajukan Surat Keterangan Resmi</h2>
                </div>
                <p className="mt-1 text-xs text-slate-600">
                    Pengajuan akan diverifikasi Tata Usaha / Operator PKBM. Setelah disetujui, dokumen PDF resmi ber-QR Code dapat langsung diunduh dari halaman ini.
                </p>

                <form onSubmit={submitLetterRequest} className="mt-4 space-y-4">
                    <div className="grid gap-4 md:grid-cols-2">
                        <div>
                            <FieldLabel htmlFor="portal_letter_type" required>
                                Jenis Surat yang Diajukan
                            </FieldLabel>
                            <SelectNative
                                id="portal_letter_type"
                                value={reqForm.data.letter_type}
                                onChange={(e) => reqForm.setData('letter_type', e.target.value)}
                            >
                                <option value="aktif_belajar">Surat Keterangan Aktif Belajar</option>
                                <option value="mutasi_pindah">Surat Keterangan Mutasi / Pindah</option>
                                {selectedStudent.status === 'lulus' && (
                                    <option value="keterangan_lulus">
                                        Surat Keterangan Kelulusan / Pengantar SKL
                                    </option>
                                )}
                            </SelectNative>
                            <FieldError message={reqForm.errors.letter_type} />
                        </div>
                        <div>
                            <FieldLabel htmlFor="portal_destination">Instansi / Tujuan Surat (Opsional)</FieldLabel>
                            <Input
                                id="portal_destination"
                                value={reqForm.data.destination_institution}
                                onChange={(e) => reqForm.setData('destination_institution', e.target.value)}
                                placeholder="Contoh: Kelurahan / Dinas Sosial / Perusahaan"
                            />
                            <FieldError message={reqForm.errors.destination_institution} />
                        </div>
                    </div>

                    <div>
                        <FieldLabel htmlFor="portal_purpose" required>
                            Keperluan Pengajuan Surat
                        </FieldLabel>
                        <Input
                            id="portal_purpose"
                            value={reqForm.data.purpose}
                            onChange={(e) => reqForm.setData('purpose', e.target.value)}
                            placeholder="Contoh: Persyaratan pendaftaran beasiswa / surat keterangan kerja"
                        />
                        <FieldError message={reqForm.errors.purpose} />
                    </div>

                    <div>
                        <FieldLabel htmlFor="portal_notes">Catatan Tambahan (Opsional)</FieldLabel>
                        <Textarea
                            id="portal_notes"
                            rows={2}
                            value={reqForm.data.notes}
                            onChange={(e) => reqForm.setData('notes', e.target.value)}
                            placeholder="Informasi tambahan bagi petugas Tata Usaha PKBM..."
                        />
                        <FieldError message={reqForm.errors.notes} />
                    </div>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={reqForm.processing}>
                            <Send className="h-4 w-4" aria-hidden="true" />
                            {reqForm.processing ? 'Mengirim Pengajuan...' : 'Kirim Pengajuan Surat'}
                        </Button>
                    </div>
                </form>
            </Card>

            {selectedStudent.status === 'lulus' && (
                <Card className="p-6 border-[#14533D]/25">
                    <div className="flex items-center gap-2">
                        <GraduationCap className="h-5 w-5 text-[#14533D]" aria-hidden="true" />
                        <h2 className="text-base font-bold text-slate-900">
                            Formulir Tracer Study Alumni PKBM
                        </h2>
                    </div>
                    <p className="mt-1 text-xs text-slate-600">
                        Bagikan perkembangan studi, pekerjaan, atau usaha Anda setelah lulus untuk mendukung peningkatan mutu layanan PKBM Karsa Belajar.
                    </p>

                    <form onSubmit={submitTracer} className="mt-4 space-y-4">
                        <div className="grid gap-4 md:grid-cols-2">
                            <div>
                                <FieldLabel htmlFor="tr_activity" required>
                                    Aktivitas Utama Saat Ini
                                </FieldLabel>
                                <SelectNative
                                    id="tr_activity"
                                    value={tracerForm.data.activity_status}
                                    onChange={(e) => tracerForm.setData('activity_status', e.target.value)}
                                >
                                    <option value="lanjut_pendidikan">Melanjutkan Pendidikan / Kuliah</option>
                                    <option value="bekerja">Bekerja / Karyawan</option>
                                    <option value="wirausaha">Wirausaha / UMKM Mandiri</option>
                                    <option value="mencari_kerja">Persiapan / Mencari Kerja</option>
                                    <option value="lainnya">Kegiatan Keluarga / Sosial</option>
                                </SelectNative>
                                <FieldError message={tracerForm.errors.activity_status} />
                            </div>
                            <div>
                                <FieldLabel htmlFor="tr_relevance">Relevansi Keterampilan PKBM</FieldLabel>
                                <SelectNative
                                    id="tr_relevance"
                                    value={tracerForm.data.skill_relevance}
                                    onChange={(e) => tracerForm.setData('skill_relevance', e.target.value)}
                                >
                                    <option value="sangat_relevan">Sangat Relevan</option>
                                    <option value="relevan">Relevan</option>
                                    <option value="cukup_relevan">Cukup Relevan</option>
                                    <option value="tidak_relevan">Belum Relevan</option>
                                </SelectNative>
                            </div>
                        </div>

                        <div className="grid gap-4 md:grid-cols-3">
                            <div>
                                <FieldLabel htmlFor="tr_inst">Kampus / Perusahaan / Nama Usaha</FieldLabel>
                                <Input
                                    id="tr_inst"
                                    value={tracerForm.data.destination_institution}
                                    onChange={(e) => tracerForm.setData('destination_institution', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="tr_pos">Jurusan / Jabatan / Bidang Usaha</FieldLabel>
                                <Input
                                    id="tr_pos"
                                    value={tracerForm.data.position_or_major}
                                    onChange={(e) => tracerForm.setData('position_or_major', e.target.value)}
                                />
                            </div>
                            <div>
                                <FieldLabel htmlFor="tr_city">Kota</FieldLabel>
                                <Input
                                    id="tr_city"
                                    value={tracerForm.data.city}
                                    onChange={(e) => tracerForm.setData('city', e.target.value)}
                                />
                            </div>
                        </div>

                        <div>
                            <FieldLabel htmlFor="tr_quote">Testimoni / Pesan untuk Calon Warga Belajar</FieldLabel>
                            <Textarea
                                id="tr_quote"
                                rows={3}
                                value={tracerForm.data.testimonial_quote}
                                onChange={(e) => tracerForm.setData('testimonial_quote', e.target.value)}
                                placeholder="Ceritakan pengalaman positif Anda selama belajar di PKBM Karsa Belajar..."
                            />
                        </div>

                        <div className="flex justify-end">
                            <Button type="submit" disabled={tracerForm.processing}>
                                {tracerForm.processing ? 'Menyimpan...' : 'Simpan Tracer Study'}
                            </Button>
                        </div>
                    </form>
                </Card>
            )}
        </div>
    );
}

export default function BelajarLettersAndAlumni({
    linkedStudents,
    selectedStudent,
    letterRequests,
    officialLetters,
    alumniTracer,
}: Props) {
    return (
        <BelajarLayout>
            <SeoHead title="Pengajuan Surat Resmi & Tracer Alumni" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900">Pengajuan Surat Resmi &amp; Alumni</h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Ajukan surat keterangan secara mandiri, pantau status verifikasi Tata Usaha, dan unduh arsip surat PDF ber-QR Code.
                        </p>
                    </div>
                    {linkedStudents.length > 1 && selectedStudent && (
                        <SelectNative
                            value={String(selectedStudent.id)}
                            onChange={(e) =>
                                router.get('/belajar/persuratan', { wb: e.target.value }, { replace: true })
                            }
                            aria-label="Pilih Warga Belajar"
                            className="w-64"
                        >
                            {linkedStudents.map((st) => (
                                <option key={st.id} value={st.id}>
                                    {st.full_name} ({st.program_name})
                                </option>
                            ))}
                        </SelectNative>
                    )}
                </div>

                {selectedStudent && (
                    <RequestAndTracerForms
                        key={selectedStudent.id}
                        selectedStudent={selectedStudent}
                        alumniTracer={alumniTracer}
                    />
                )}

                {/* Riwayat Pengajuan Surat */}
                <Card className="p-6 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">Riwayat Pengajuan Surat Saya</h2>
                    {letterRequests.length === 0 ? (
                        <EmptyState
                            title="Belum ada pengajuan surat"
                            description="Gunakan formulir di atas apabila Anda membutuhkan Surat Keterangan Aktif Belajar atau surat resmi lainnya."
                        />
                    ) : (
                        <div
                            tabIndex={0}
                            role="region"
                            aria-label="Tabel riwayat pengajuan surat Warga Belajar"
                            className="table-scroll-region"
                        >
                            <table className="w-full min-w-[720px] text-left text-sm">
                                <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-600">
                                    <tr>
                                        <th scope="col" className="px-3 py-2">Kode &amp; Tanggal</th>
                                        <th scope="col" className="px-3 py-2">Jenis &amp; Keperluan</th>
                                        <th scope="col" className="px-3 py-2">Status &amp; Catatan TU</th>
                                        <th scope="col" className="px-3 py-2 text-right">Dokumen</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {letterRequests.map((req) => (
                                        <tr key={req.id}>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-mono text-xs font-bold text-slate-900">
                                                    {req.request_code}
                                                </p>
                                                <p className="text-xs text-slate-500">
                                                    {formatTanggal(req.created_at, true)}
                                                </p>
                                            </td>
                                            <td className="px-3 py-3 align-top">
                                                <p className="font-semibold text-slate-900">
                                                    {labelJenisSurat(req.letter_type)}
                                                </p>
                                                <p className="text-xs text-slate-600">{req.purpose}</p>
                                            </td>
                                            <td className="px-3 py-3 align-top space-y-1">
                                                <Badge tone={toneStatusPengajuanSurat(req.status)}>
                                                    {labelStatusPengajuanSurat(req.status)}
                                                </Badge>
                                                {req.official_letter_number && (
                                                    <p className="font-mono text-[11px] font-semibold text-[#14533D]">
                                                        No. {req.official_letter_number}
                                                    </p>
                                                )}
                                                {req.review_notes && (
                                                    <p className="text-xs text-slate-600">{req.review_notes}</p>
                                                )}
                                            </td>
                                            <td className="px-3 py-3 align-top text-right">
                                                {req.pdf_url ? (
                                                    <Button asChild variant="outline" size="sm">
                                                        <a href={req.pdf_url} target="_blank" rel="noreferrer">
                                                            <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                            Unduh PDF
                                                        </a>
                                                    </Button>
                                                ) : (
                                                    <span className="text-xs text-slate-400">Menunggu</span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Card>

                {/* Arsip Surat Resmi yang Telah Diterbitkan */}
                <Card className="p-6 space-y-4">
                    <h2 className="text-base font-bold text-slate-900">Arsip Surat Resmi Terbit</h2>
                    {officialLetters.length === 0 ? (
                        <p className="text-sm text-slate-500">
                            Belum ada surat resmi ber-QR Code yang diterbitkan atas nama Warga Belajar ini.
                        </p>
                    ) : (
                        <div className="divide-y divide-slate-100">
                            {officialLetters.map((letter) => (
                                <div
                                    key={letter.id}
                                    className="py-3 flex flex-wrap items-center justify-between gap-3"
                                >
                                    <div>
                                        <p className="font-mono text-xs font-bold text-[#14533D]">
                                            {letter.letter_number}
                                        </p>
                                        <p className="text-sm font-semibold text-slate-900">{letter.subject}</p>
                                        <p className="text-xs text-slate-500">
                                            Terbit {formatTanggal(letter.issued_date)}
                                            {letter.verification_code ? ` • QR ${letter.verification_code}` : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {letter.verification_url && (
                                            <Button asChild variant="ghost" size="sm">
                                                <a href={letter.verification_url} target="_blank" rel="noreferrer">
                                                    <QrCode className="h-3.5 w-3.5" aria-hidden="true" />
                                                    Verifikasi
                                                </a>
                                            </Button>
                                        )}
                                        <Button asChild variant="outline" size="sm">
                                            <a href={letter.pdf_url} target="_blank" rel="noreferrer">
                                                <FileDown className="h-3.5 w-3.5" aria-hidden="true" />
                                                Unduh PDF
                                            </a>
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </Card>
            </div>
        </BelajarLayout>
    );
}

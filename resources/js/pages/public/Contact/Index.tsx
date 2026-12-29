import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Clock, Mail, MapPin, Phone, Send } from 'lucide-react';
import { SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLabel, Input, Textarea } from '@/components/ui/form-controls';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { whatsappUrl } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface ContactProps {
    contact: {
        name: string;
        address: string;
        village: string | null;
        district: string | null;
        city: string;
        province: string;
        postal_code: string | null;
        phone: string;
        whatsapp_number: string;
        email: string;
        service_hours: string;
        latitude: string | null;
        longitude: string | null;
        map_embed_url: string | null;
    } | null;
    honeypot: {
        enabled: boolean;
        nameFieldName: string;
        validFromFieldName: string;
        encryptedValidFrom: string;
    };
}

export default function ContactIndex({ contact, honeypot }: ContactProps) {
    const { flash } = usePage<SharedProps>().props;

    const initialData: Record<string, string> = {
        sender_name: '',
        sender_phone: '',
        sender_email: '',
        subject: '',
        message: '',
        ...(honeypot.enabled
            ? {
                  [honeypot.nameFieldName]: '',
                  [honeypot.validFromFieldName]: honeypot.encryptedValidFrom,
              }
            : {}),
    };

    const form = useForm(initialData);

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>): void => {
        e.preventDefault();
        form.post('/kontak', {
            preserveScroll: true,
            onSuccess: () => {
                form.setData({
                    ...initialData,
                });
            },
        });
    };

    return (
        <PublicLayout>
            <SeoHead
                title="Kontak & Layanan Masyarakat"
                description="Alamat sekretariat, jam layanan, kontak WhatsApp resmi, dan formulir pertanyaan masyarakat."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Layanan Informasi Publik</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Kontak &amp; Sekretariat PKBM
                    </h1>
                    <p className="mt-3 max-w-3xl text-base text-slate-600">
                        Sampaikan pertanyaan seputar PPDB, penyetaraan rapor pindahan, beasiswa BOP, maupun kerja sama literasi TBM.
                    </p>
                </div>
            </section>

            <div className="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:px-8">
                {/* Contact Info & Map */}
                <div className="lg:col-span-5 space-y-6">
                    {contact && (
                        <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 space-y-4">
                            <h2 className="font-editorial text-xl font-bold text-slate-900">{contact.name}</h2>
                            <div className="space-y-3 text-sm text-slate-700">
                                <div className="flex items-start gap-3">
                                    <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                    <span>
                                        {contact.address}
                                        {contact.village ? `, Kel. ${contact.village}` : ''}
                                        {contact.district ? `, Kec. ${contact.district}` : ''}, {contact.city},{' '}
                                        {contact.province} {contact.postal_code}
                                    </span>
                                </div>
                                <div className="flex items-start gap-3">
                                    <Clock className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                    <span>{contact.service_hours}</span>
                                </div>
                                <div className="flex items-start gap-3">
                                    <Phone className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                    <span className="tabular-nums">{contact.phone}</span>
                                </div>
                                <div className="flex items-start gap-3">
                                    <Mail className="mt-0.5 h-4 w-4 shrink-0 text-[#14533D]" aria-hidden="true" />
                                    <span>{contact.email}</span>
                                </div>
                            </div>

                            <div className="pt-2">
                                <Button asChild variant="accent" className="w-full">
                                    <a
                                        href={whatsappUrl(
                                            contact.whatsapp_number,
                                            'Halo Sekretariat Karsa Belajar, saya ingin menanyakan informasi layanan PKBM.',
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <Phone className="h-4 w-4" aria-hidden="true" />
                                        Chat WhatsApp Resmi Lembaga
                                    </a>
                                </Button>
                            </div>
                        </div>
                    )}

                    {contact?.map_embed_url && (
                        <div className="overflow-hidden rounded-xl border border-[#E5E2DC] bg-white">
                            <iframe
                                title={`Peta lokasi ${contact.name}`}
                                src={contact.map_embed_url}
                                className="h-64 w-full border-0"
                                loading="lazy"
                            />
                        </div>
                    )}
                </div>

                {/* Anti-spam Contact Form */}
                <div className="lg:col-span-7">
                    <div className="rounded-xl border border-[#E5E2DC] bg-white p-6 sm:p-8">
                        <h2 className="font-editorial text-2xl font-bold text-slate-900">Kirim Pesan ke Sekretariat</h2>
                        <p className="mt-1 text-sm text-slate-600">
                            Pesan Anda langsung tercatat di kotak masuk layanan administrasi PKBM.
                        </p>

                        {flash.ticketCode && (
                            <div className="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 flex items-start gap-3">
                                <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" aria-hidden="true" />
                                <div>
                                    <p className="font-bold">Pesan berhasil diterima!</p>
                                    <p className="mt-0.5">
                                        Nomor tiket layanan Anda:{' '}
                                        <span className="font-mono font-bold tabular-nums">{flash.ticketCode}</span>.
                                    </p>
                                </div>
                            </div>
                        )}

                        <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                            {honeypot.enabled && (
                                <div className="hidden" aria-hidden="true">
                                    <input
                                        type="text"
                                        name={honeypot.nameFieldName}
                                        value={form.data[honeypot.nameFieldName] ?? ''}
                                        onChange={(e) => form.setData(honeypot.nameFieldName, e.target.value)}
                                        tabIndex={-1}
                                        autoComplete="off"
                                    />
                                    <input
                                        type="hidden"
                                        name={honeypot.validFromFieldName}
                                        value={form.data[honeypot.validFromFieldName] ?? ''}
                                    />
                                </div>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="sender_name" required>
                                        Nama Lengkap
                                    </FieldLabel>
                                    <Input
                                        id="sender_name"
                                        value={form.data.sender_name ?? ''}
                                        onChange={(e) => form.setData('sender_name', e.target.value)}
                                        autoComplete="name"
                                        required
                                        aria-invalid={Boolean(form.errors.sender_name)}
                                    />
                                    <FieldError message={form.errors.sender_name} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="sender_phone" required>
                                        Nomor WhatsApp / Telepon
                                    </FieldLabel>
                                    <Input
                                        id="sender_phone"
                                        type="tel"
                                        value={form.data.sender_phone ?? ''}
                                        onChange={(e) => form.setData('sender_phone', e.target.value)}
                                        autoComplete="tel"
                                        placeholder="08xxxxxxxxxx"
                                        required
                                        aria-invalid={Boolean(form.errors.sender_phone)}
                                    />
                                    <FieldError message={form.errors.sender_phone} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <FieldLabel htmlFor="sender_email">Alamat Surel (Opsional)</FieldLabel>
                                    <Input
                                        id="sender_email"
                                        type="email"
                                        value={form.data.sender_email ?? ''}
                                        onChange={(e) => form.setData('sender_email', e.target.value)}
                                        autoComplete="email"
                                        aria-invalid={Boolean(form.errors.sender_email)}
                                    />
                                    <FieldError message={form.errors.sender_email} />
                                </div>
                                <div>
                                    <FieldLabel htmlFor="subject" required>
                                        Perihal / Topik
                                    </FieldLabel>
                                    <Input
                                        id="subject"
                                        value={form.data.subject ?? ''}
                                        onChange={(e) => form.setData('subject', e.target.value)}
                                        placeholder="Contoh: Syarat Paket C Pindahan"
                                        required
                                        aria-invalid={Boolean(form.errors.subject)}
                                    />
                                    <FieldError message={form.errors.subject} />
                                </div>
                            </div>

                            <div>
                                <FieldLabel htmlFor="message" required>
                                    Isi Pesan
                                </FieldLabel>
                                <Textarea
                                    id="message"
                                    rows={5}
                                    value={form.data.message ?? ''}
                                    onChange={(e) => form.setData('message', e.target.value)}
                                    placeholder="Tuliskan pertanyaan atau kebutuhan konsultasi Anda secara jelas..."
                                    required
                                    aria-invalid={Boolean(form.errors.message)}
                                />
                                <FieldError message={form.errors.message} />
                            </div>

                            <div className="flex justify-end pt-2">
                                <Button type="submit" size="lg" disabled={form.processing}>
                                    <Send className="h-4 w-4" aria-hidden="true" />
                                    {form.processing ? 'Mengirim Pesan...' : 'Kirim Pesan'}
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}

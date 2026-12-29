import { Link } from '@inertiajs/react';
import * as Accordion from '@radix-ui/react-accordion';
import { ChevronDown } from 'lucide-react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { cn } from '@/lib/utils';

interface FaqItem {
    id: number;
    question: string;
    answer_html: string;
    category_name: string;
}

export default function FaqIndex({
    faqs,
    categories,
    activeCategory,
}: {
    faqs: FaqItem[];
    categories: Array<{ id: number; name: string; slug: string }>;
    activeCategory: string;
}) {
    return (
        <PublicLayout>
            <SeoHead
                title="Tanya Jawab (FAQ)"
                description="Jawaban atas pertanyaan umum calon Warga Belajar mengenai PPDB Paket A/B/C, ijazah, SKK, jadwal fleksibel, dan subsidi BOP."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Pusat Informasi Warga</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Pertanyaan yang Sering Diajukan (FAQ)
                    </h1>
                    <div className="mt-6 flex flex-wrap gap-2">
                        <Link
                            href="/faq"
                            className={cn(
                                'rounded-lg px-4 py-2 text-sm font-semibold',
                                activeCategory === ''
                                    ? 'bg-[#14533D] text-white'
                                    : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                            )}
                        >
                            Semua Topik
                        </Link>
                        {categories.map((cat) => (
                            <Link
                                key={cat.id}
                                href={`/faq?kategori=${cat.slug}`}
                                className={cn(
                                    'rounded-lg px-4 py-2 text-sm font-semibold',
                                    activeCategory === cat.slug
                                        ? 'bg-[#14533D] text-white'
                                        : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                                )}
                            >
                                {cat.name}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
                {faqs.length === 0 ? (
                    <EmptyState
                        title="Belum ada FAQ pada topik ini"
                        description="Silakan hubungi kami melalui halaman Kontak apabila Anda memiliki pertanyaan khusus."
                    />
                ) : (
                    <Accordion.Root type="multiple" defaultValue={[String(faqs[0]?.id ?? '')]} className="space-y-3">
                        {faqs.map((faq) => (
                            <Accordion.Item
                                key={faq.id}
                                value={String(faq.id)}
                                className="overflow-hidden rounded-xl border border-[#E5E2DC] bg-white"
                            >
                                <Accordion.Header>
                                    <Accordion.Trigger className="group flex w-full items-center justify-between gap-4 px-6 py-4 text-left text-base font-bold text-slate-900 hover:bg-[#FAF8F5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#14533D]">
                                        <div>
                                            <span className="block text-[11px] font-semibold uppercase tracking-wider text-[#B85D19]">
                                                {faq.category_name}
                                            </span>
                                            <span className="mt-0.5 block">{faq.question}</span>
                                        </div>
                                        <ChevronDown
                                            className="h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200 group-data-[state=open]:rotate-180"
                                            aria-hidden="true"
                                        />
                                    </Accordion.Trigger>
                                </Accordion.Header>
                                <Accordion.Content className="border-t border-slate-100 px-6 py-4">
                                    <div
                                        className="prose-editorial text-sm"
                                        dangerouslySetInnerHTML={{ __html: faq.answer_html }}
                                    />
                                </Accordion.Content>
                            </Accordion.Item>
                        ))}
                    </Accordion.Root>
                )}

                <div className="mt-10 rounded-xl border border-[#E5E2DC] bg-white p-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="font-bold text-slate-900">Masih ada hal yang ingin ditanyakan?</p>
                        <p className="text-sm text-slate-600">
                            Kirim pertanyaan tertulis ke tim sekretariat kami dan dapatkan nomor tiket layanan.
                        </p>
                    </div>
                    <Button asChild variant="primary">
                        <Link href="/kontak">Hubungi Sekretariat</Link>
                    </Button>
                </div>
            </section>
        </PublicLayout>
    );
}

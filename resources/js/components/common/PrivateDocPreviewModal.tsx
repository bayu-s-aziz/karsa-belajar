import { ExternalLink, FileText, Lock } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { formatUkuranBerkas, labelKategoriDokumen } from '@/lib/utils';

export interface PreviewablePrivateDoc {
    id: number;
    uuid: string;
    category: string;
    original_name: string;
    mime_type: string;
    size_bytes: number;
    signed_url: string;
}

export function PrivateDocPreviewModal({
    doc,
    onClose,
}: {
    doc: PreviewablePrivateDoc | null;
    onClose: () => void;
}) {
    const isImage = doc?.mime_type.startsWith('image/') ?? false;
    const isPdf = doc?.mime_type === 'application/pdf';

    return (
        <Dialog open={doc !== null} onOpenChange={(open) => !open && onClose()}>
            {doc && (
                <DialogContent
                    title={`Pratinjau Dokumen: ${labelKategoriDokumen(doc.category)}`}
                    description={`${doc.original_name} • ${formatUkuranBerkas(doc.size_bytes)} • Tautan bertanda tangan sementara (15 menit)`}
                    maxWidth="max-w-4xl"
                >
                    <div className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/70 px-3.5 py-2 text-xs text-emerald-900">
                            <span className="inline-flex items-center gap-1.5 font-medium">
                                <Lock className="h-3.5 w-3.5 text-[#14533D]" aria-hidden="true" />
                                Dokumen disimpan di penyimpanan privat terenkripsi akses dan dilayani melalui Temporary Signed URL.
                            </span>
                            <Button asChild variant="outline" size="sm">
                                <a href={doc.signed_url} target="_blank" rel="noopener noreferrer">
                                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                    Buka di Tab Baru
                                </a>
                            </Button>
                        </div>

                        <div className="overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                            {isImage ? (
                                <div className="flex max-h-[65dvh] items-center justify-center p-4">
                                    <img
                                        src={doc.signed_url}
                                        alt={`Pratinjau ${labelKategoriDokumen(doc.category)}`}
                                        className="max-h-[60dvh] w-auto rounded object-contain shadow-xs"
                                    />
                                </div>
                            ) : isPdf ? (
                                <iframe
                                    src={doc.signed_url}
                                    title={`Pratinjau PDF ${doc.original_name}`}
                                    className="h-[65dvh] w-full bg-white"
                                />
                            ) : (
                                <div className="flex flex-col items-center justify-center gap-3 p-12 text-center">
                                    <FileText className="h-10 w-10 text-slate-400" aria-hidden="true" />
                                    <p className="text-sm font-medium text-slate-700">
                                        Pratinjau langsung tidak tersedia untuk tipe berkas {doc.mime_type}.
                                    </p>
                                    <Button asChild variant="primary" size="sm">
                                        <a href={doc.signed_url} target="_blank" rel="noopener noreferrer">
                                            Unduh / Buka Berkas
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </div>
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}

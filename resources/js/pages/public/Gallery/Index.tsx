import { Calendar, ChevronLeft, ChevronRight, Images } from 'lucide-react';
import { useEffect, useState } from 'react';
import { EmptyState, SeoHead } from '@/components/common/SeoAndPagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent } from '@/components/ui/dialog';
import { Badge } from '@/components/ui/primitives';
import PublicLayout from '@/layouts/PublicLayout';
import { formatTanggal } from '@/lib/utils';

interface PhotoItem {
    id: number;
    url: string;
    caption: string | null;
    alt_text: string;
}

interface AlbumItem {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    event_date: string;
    category_name: string | null;
    cover_url: string | null;
    photos: PhotoItem[];
}

export default function GalleryIndex({ albums }: { albums: AlbumItem[] }) {
    const [activeAlbum, setActiveAlbum] = useState<AlbumItem | null>(null);
    const [photoIndex, setPhotoIndex] = useState(0);

    const openAlbumPhoto = (album: AlbumItem, index: number): void => {
        setActiveAlbum(album);
        setPhotoIndex(index);
    };

    useEffect(() => {
        if (!activeAlbum) {
            return;
        }
        const onKeyDown = (e: KeyboardEvent): void => {
            if (e.key === 'ArrowRight') {
                setPhotoIndex((prev) => (prev + 1) % activeAlbum.photos.length);
            } else if (e.key === 'ArrowLeft') {
                setPhotoIndex((prev) => (prev - 1 + activeAlbum.photos.length) % activeAlbum.photos.length);
            }
        };
        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [activeAlbum]);

    const currentPhoto = activeAlbum?.photos[photoIndex] ?? null;

    return (
        <PublicLayout>
            <SeoHead
                title="Galeri Kegiatan"
                description="Dokumentasi visual kegiatan belajar kesetaraan, praktik keterampilan, dan aktivitas Taman Bacaan Masyarakat."
            />

            <section className="border-b border-[#E5E2DC] bg-white">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <Badge tone="primary">Dokumentasi PKBM</Badge>
                    <h1 className="mt-3 font-editorial text-3xl font-bold text-slate-900 sm:text-4xl">
                        Galeri Kegiatan
                    </h1>
                    <p className="mt-3 max-w-3xl text-base text-slate-600">
                        Potret pembelajaran tatap muka, tutorial malam, praktik studio keterampilan, serta literasi warga di TBM.
                    </p>
                </div>
            </section>

            <section className="mx-auto max-w-7xl space-y-10 px-4 py-12 sm:px-6 lg:px-8">
                {albums.length === 0 ? (
                    <EmptyState
                        title="Belum ada album foto terpublikasi"
                        description="Dokumentasi kegiatan PKBM akan ditampilkan di halaman ini setelah diterbitkan oleh pengelola konten."
                    />
                ) : (
                    albums.map((album) => (
                        <div key={album.id} className="rounded-2xl border border-[#E5E2DC] bg-white p-6 sm:p-8">
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2 text-xs">
                                        {album.category_name && <Badge tone="accent">{album.category_name}</Badge>}
                                        <span className="inline-flex items-center gap-1 text-slate-500">
                                            <Calendar className="h-3.5 w-3.5" aria-hidden="true" />
                                            {formatTanggal(album.event_date)}
                                        </span>
                                    </div>
                                    <h2 className="mt-2 font-editorial text-2xl font-bold text-slate-900">
                                        {album.title}
                                    </h2>
                                    {album.description && (
                                        <p className="mt-1.5 max-w-3xl text-sm text-slate-600">{album.description}</p>
                                    )}
                                </div>
                                <span className="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                                    <Images className="h-3.5 w-3.5" aria-hidden="true" />
                                    {album.photos.length} Foto
                                </span>
                            </div>

                            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {album.photos.map((photo, index) => (
                                    <button
                                        key={photo.id}
                                        type="button"
                                        onClick={() => openAlbumPhoto(album, index)}
                                        className="group overflow-hidden rounded-xl border border-[#E5E2DC] bg-[#FAF8F5] text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#14533D]"
                                    >
                                        <img
                                            src={photo.url}
                                            alt={photo.alt_text}
                                            className="aspect-16/10 w-full object-cover transition-transform duration-200 group-hover:scale-[1.02]"
                                        />
                                        {photo.caption && (
                                            <p className="p-3 text-xs font-medium text-slate-700">{photo.caption}</p>
                                        )}
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))
                )}
            </section>

            <Dialog open={Boolean(activeAlbum && currentPhoto)} onOpenChange={(open) => !open && setActiveAlbum(null)}>
                {activeAlbum && currentPhoto && (
                    <DialogContent
                        title={activeAlbum.title}
                        description={`Foto ${photoIndex + 1} dari ${activeAlbum.photos.length} • Gunakan tombol panah kiri/kanan untuk berpindah foto.`}
                        maxWidth="max-w-4xl"
                    >
                        <div className="space-y-4">
                            <img
                                src={currentPhoto.url}
                                alt={currentPhoto.alt_text}
                                className="max-h-[65dvh] w-full rounded-lg border border-slate-200 bg-slate-50 object-contain"
                            />
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <p className="text-sm text-slate-700">{currentPhoto.caption || currentPhoto.alt_text}</p>
                                {activeAlbum.photos.length > 1 && (
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                setPhotoIndex(
                                                    (prev) => (prev - 1 + activeAlbum.photos.length) % activeAlbum.photos.length,
                                                )
                                            }
                                        >
                                            <ChevronLeft className="h-4 w-4" aria-hidden="true" />
                                            Sebelumnya
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                setPhotoIndex((prev) => (prev + 1) % activeAlbum.photos.length)
                                            }
                                        >
                                            Berikutnya
                                            <ChevronRight className="h-4 w-4" aria-hidden="true" />
                                        </Button>
                                    </div>
                                )}
                            </div>
                        </div>
                    </DialogContent>
                )}
            </Dialog>
        </PublicLayout>
    );
}

<?php

namespace App\Http\Controllers\Belajar;

use App\Http\Controllers\Controller;
use App\Models\TbmCollection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TbmCatalogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $search = trim((string) $request->string('cari', ''));
        $category = trim((string) $request->string('kategori', ''));

        $collections = TbmCollection::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString()
            ->through(static fn (TbmCollection $book): array => [
                'id' => $book->id,
                'code' => $book->code,
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'publication_year' => $book->publication_year,
                'category' => $book->category,
                'isbn' => $book->isbn,
                'stock_total' => $book->stock_total,
                'stock_available' => $book->stock_available,
                'synopsis' => $book->synopsis,
            ]);

        $categories = TbmCollection::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values()
            ->all();

        return Inertia::render('belajar/TbmCatalog', [
            'collections' => $collections,
            'categories' => $categories,
            'filters' => [
                'cari' => $search,
                'kategori' => $category,
            ],
        ]);
    }
}

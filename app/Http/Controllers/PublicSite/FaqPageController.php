<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsFaq;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FaqPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $categorySlug = trim((string) $request->string('kategori', ''));

        $faqs = CmsFaq::query()
            ->where('is_published', true)
            ->with('category:id,name,slug')
            ->when($categorySlug !== '', function ($query) use ($categorySlug): void {
                $query->whereHas('category', fn ($sub) => $sub->where('slug', $categorySlug));
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (CmsFaq $faq): array => [
                'id' => $faq->id,
                'question' => $faq->question,
                'answer_html' => $faq->answer_html,
                'category_name' => $faq->category?->name ?? 'Umum',
                'category_slug' => $faq->category?->slug ?? 'umum',
            ]);

        $categories = CmsCategory::query()
            ->where('type', 'faq')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        return Inertia::render('public/Faq/Index', [
            'faqs' => $faqs,
            'categories' => $categories,
            'activeCategory' => $categorySlug,
        ]);
    }
}

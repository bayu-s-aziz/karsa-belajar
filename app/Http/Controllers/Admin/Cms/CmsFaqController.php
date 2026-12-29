<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\CmsCategory;
use App\Models\CmsFaq;
use App\Services\HtmlSanitizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CmsFaqController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-cms');

        $faqs = CmsFaq::query()
            ->with('category:id,name')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (CmsFaq $faq): array => [
                'id' => $faq->id,
                'category_id' => $faq->category_id,
                'category_name' => $faq->category?->name ?? 'Umum',
                'question' => $faq->question,
                'answer_html' => $faq->answer_html,
                'sort_order' => $faq->sort_order,
                'is_published' => $faq->is_published,
            ]);

        $categories = CmsCategory::query()
            ->where('type', 'faq')
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        return Inertia::render('admin/Cms/Faqs', [
            'faqs' => $faqs,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:cms_categories,id'],
            'question' => ['required', 'string', 'max:255'],
            'answer_html' => ['required', 'string'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_published' => ['required', 'boolean'],
        ]);

        $validated['answer_html'] = $sanitizer->sanitize($validated['answer_html']);

        CmsFaq::query()->create($validated);

        return back()->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function update(Request $request, CmsFaq $faq, HtmlSanitizerService $sanitizer): RedirectResponse
    {
        Gate::authorize('manage-cms');

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:cms_categories,id'],
            'question' => ['required', 'string', 'max:255'],
            'answer_html' => ['required', 'string'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_published' => ['required', 'boolean'],
        ]);

        $validated['answer_html'] = $sanitizer->sanitize($validated['answer_html']);
        $faq->update($validated);

        return back()->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(CmsFaq $faq): RedirectResponse
    {
        Gate::authorize('manage-cms');
        $faq->delete();

        return back()->with('success', 'FAQ berhasil dihapus.');
    }
}

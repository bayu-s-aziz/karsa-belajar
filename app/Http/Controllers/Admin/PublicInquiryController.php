<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublicInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PublicInquiryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', PublicInquiry::class);

        $status = trim((string) $request->string('status', ''));
        $search = trim((string) $request->string('cari', ''));

        $inquiries = PublicInquiry::query()
            ->with('handler:id,name')
            ->when(in_array($status, ['baru', 'diproses', 'selesai'], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('ticket_code', 'like', "%{$search}%")
                        ->orWhere('sender_name', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(static fn (PublicInquiry $inquiry): array => [
                'id' => $inquiry->id,
                'ticket_code' => $inquiry->ticket_code,
                'sender_name' => $inquiry->sender_name,
                'sender_phone' => $inquiry->sender_phone,
                'sender_email' => $inquiry->sender_email,
                'subject' => $inquiry->subject,
                'message' => $inquiry->message,
                'status' => $inquiry->status,
                'handler_name' => $inquiry->handler?->name,
                'internal_notes' => $inquiry->internal_notes ?? '',
                'replied_at' => $inquiry->replied_at?->toIso8601String(),
                'created_at' => $inquiry->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/Inquiries/Index', [
            'inquiries' => $inquiries,
            'filters' => [
                'status' => $status,
                'cari' => $search,
            ],
            'counts' => [
                'baru' => PublicInquiry::query()->where('status', 'baru')->count(),
                'diproses' => PublicInquiry::query()->where('status', 'diproses')->count(),
                'selesai' => PublicInquiry::query()->where('status', 'selesai')->count(),
            ],
        ]);
    }

    public function update(Request $request, PublicInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('update', $inquiry);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:baru,diproses,selesai'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $inquiry->update([
            'status' => $validated['status'],
            'internal_notes' => $validated['internal_notes'] ?? null,
            'handled_by' => $request->user()->id,
            'replied_at' => $validated['status'] === 'selesai' ? ($inquiry->replied_at ?? now()) : $inquiry->replied_at,
        ]);

        return back()->with('success', "Status pesan {$inquiry->ticket_code} berhasil diperbarui.");
    }
}

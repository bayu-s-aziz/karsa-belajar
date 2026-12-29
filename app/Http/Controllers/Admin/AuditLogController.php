<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('view-audit-logs');

        $search = trim((string) $request->string('cari', ''));
        $logName = trim((string) $request->string('modul', ''));

        $logs = Activity::query()
            ->with('causer:id,name,username')
            ->when($logName !== '', fn ($q) => $q->where('log_name', $logName))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('event', 'like', "%{$search}%")
                        ->orWhere('subject_type', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(static fn (Activity $activity): array => [
                'id' => $activity->id,
                'log_name' => $activity->log_name ?? 'umum',
                'description' => $activity->description,
                'event' => $activity->event ?? '-',
                'subject_type' => $activity->subject_type ? class_basename($activity->subject_type) : '-',
                'subject_id' => $activity->subject_id,
                'causer_name' => $activity->causer?->name ?? 'Sistem',
                'causer_username' => $activity->causer?->username,
                'attribute_changes' => $activity->attribute_changes?->toArray() ?? [],
                'properties' => $activity->properties?->toArray() ?? [],
                'created_at' => $activity->created_at?->toIso8601String(),
            ]);

        $modules = Activity::query()
            ->select('log_name')
            ->distinct()
            ->whereNotNull('log_name')
            ->orderBy('log_name')
            ->pluck('log_name')
            ->values()
            ->all();

        return Inertia::render('admin/AuditLogs/Index', [
            'logs' => $logs,
            'modules' => $modules,
            'filters' => [
                'cari' => $search,
                'modul' => $logName,
            ],
        ]);
    }
}

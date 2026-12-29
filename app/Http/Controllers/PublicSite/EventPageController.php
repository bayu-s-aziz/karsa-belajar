<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $scope = (string) $request->string('waktu', 'mendatang');

        $query = CmsEvent::query()->where('status', 'terbit');

        if ($scope === 'selesai') {
            $query->where('ends_at', '<', now())->orderByDesc('starts_at');
        } elseif ($scope === 'semua') {
            $query->orderByDesc('starts_at');
        } else {
            $scope = 'mendatang';
            $query->where('ends_at', '>=', now())->orderBy('starts_at');
        }

        $events = $query->paginate(12)->withQueryString()->through(static fn (CmsEvent $event): array => [
            'id' => $event->id,
            'title' => $event->title,
            'slug' => $event->slug,
            'description_html' => $event->description_html,
            'location' => $event->location,
            'learning_mode' => $event->learning_mode,
            'starts_at' => $event->starts_at->toIso8601String(),
            'ends_at' => $event->ends_at->toIso8601String(),
            'is_past' => $event->ends_at->isPast(),
        ]);

        return Inertia::render('public/Events/Index', [
            'events' => $events,
            'activeScope' => $scope,
        ]);
    }
}

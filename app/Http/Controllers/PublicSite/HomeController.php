<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\AlumniTestimonial;
use App\Models\CmsEvent;
use App\Models\CmsPost;
use App\Models\EducationProgram;
use App\Models\InstitutionProfile;
use App\Models\Student;
use App\Models\Tutor;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $institution = InstitutionProfile::query()->first();

        $stats = [
            'active_students' => Student::query()->where('status', 'aktif')->count(),
            'active_tutors' => Tutor::query()->where('is_active', true)->count(),
            'alumni_count' => Student::query()->where('status', 'lulus')->count(),
            'active_programs' => EducationProgram::query()->where('is_active', true)->count(),
        ];

        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'id' => $program->id,
                'code' => $program->code,
                'slug' => $program->slug,
                'name' => $program->name,
                'equivalency_label' => $program->equivalency_label,
                'category' => $program->category,
                'summary' => $program->summary,
                'total_skk_target' => $program->total_skk_target,
                'learning_modes' => $program->learning_modes_json ?? [],
                'is_accepting_ppdb' => $program->is_accepting_ppdb,
            ]);

        $latestPosts = CmsPost::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(4)
            ->get()
            ->map(static fn (CmsPost $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'type' => $post->type,
                'excerpt' => $post->excerpt,
                'is_pinned' => $post->is_pinned,
                'published_at' => $post->published_at?->toIso8601String(),
                'thumbnail_url' => $post->thumbnail_public_path ? Storage::disk('public')->url($post->thumbnail_public_path) : null,
                'category' => $post->category ? [
                    'name' => $post->category->name,
                    'slug' => $post->category->slug,
                ] : null,
                'author_name' => $post->author?->name,
            ]);

        $upcomingEvents = CmsEvent::query()
            ->where('status', 'terbit')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->get()
            ->map(static fn (CmsEvent $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'location' => $event->location,
                'learning_mode' => $event->learning_mode,
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at->toIso8601String(),
            ]);

        $testimonials = AlumniTestimonial::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(static fn (AlumniTestimonial $item): array => [
                'id' => $item->id,
                'alumni_name' => $item->alumni_name,
                'program_label' => $item->program_label,
                'current_occupation_or_campus' => $item->current_occupation_or_campus,
                'quote_text' => $item->quote_text,
            ]);

        return Inertia::render('public/Home', [
            'hero' => $institution ? [
                'title' => $institution->hero_title,
                'subtitle' => $institution->hero_subtitle,
                'banner_url' => $institution->hero_banner_public_path
                    ? Storage::disk('public')->url($institution->hero_banner_public_path)
                    : null,
                'ppdb_is_open' => $institution->ppdb_is_open,
                'ppdb_active_wave_label' => $institution->ppdb_active_wave_label,
                'ppdb_period_label' => $institution->ppdb_period_label,
                'npsn' => $institution->npsn,
                'accreditation_grade' => $institution->accreditation_grade,
            ] : null,
            'stats' => $stats,
            'programs' => $programs,
            'latestPosts' => $latestPosts,
            'upcomingEvents' => $upcomingEvents,
            'testimonials' => $testimonials,
        ]);
    }
}

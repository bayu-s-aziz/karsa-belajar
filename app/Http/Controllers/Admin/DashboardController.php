<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsAlbum;
use App\Models\CmsDownload;
use App\Models\CmsEvent;
use App\Models\CmsPost;
use App\Models\EducationProgram;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\InstitutionProfile;
use App\Models\PpdbApplication;
use App\Models\PublicInquiry;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\TbmCollection;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $profile = InstitutionProfile::query()->first();

        $programDistribution = EducationProgram::query()
            ->where('is_active', true)
            ->withCount([
                'students as active_count' => fn ($query) => $query->where('status', 'aktif'),
                'students as alumni_count' => fn ($query) => $query->where('status', 'lulus'),
            ])
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (EducationProgram $program): array => [
                'name' => $program->name,
                'code' => $program->code,
                'aktif' => (int) $program->active_count,
                'lulusan' => (int) $program->alumni_count,
            ]);

        $metrics = [
            'active_students' => Student::query()->where('status', 'aktif')->count(),
            'alumni_total' => Student::query()->where('status', 'lulus')->count(),
            'active_tutors' => Tutor::query()->where('is_active', true)->count(),
            'public_tutors' => Tutor::query()->where('is_active', true)->where('show_on_public_web', true)->count(),
            'published_posts' => CmsPost::query()->published()->count(),
            'draft_posts' => CmsPost::query()->where('status', 'draft')->count(),
            'upcoming_events' => CmsEvent::query()->where('status', 'terbit')->where('ends_at', '>=', now())->count(),
            'published_albums' => CmsAlbum::query()->where('is_published', true)->count(),
            'total_downloads' => (int) CmsDownload::query()->sum('download_count'),
            'facilities_count' => Facility::query()->count(),
            'tbm_titles' => TbmCollection::query()->count(),
            'pending_bookings' => FacilityBooking::query()->where('status', 'diajukan')->count(),
            'unread_inquiries' => PublicInquiry::query()->where('status', 'baru')->count(),
            'pending_ppdb' => PpdbApplication::query()->whereIn('status', ['menunggu_verifikasi', 'perlu_revisi'])->count(),
            'active_study_groups' => StudyGroup::query()->where('is_active', true)->count(),
        ];

        $recentInquiries = $user->can('inquiries.manage')
            ? PublicInquiry::query()
                ->latest()
                ->limit(5)
                ->get(['id', 'ticket_code', 'sender_name', 'subject', 'status', 'created_at'])
                ->map(static fn (PublicInquiry $inquiry): array => [
                    'id' => $inquiry->id,
                    'ticket_code' => $inquiry->ticket_code,
                    'sender_name' => $inquiry->sender_name,
                    'subject' => $inquiry->subject,
                    'status' => $inquiry->status,
                    'created_at' => $inquiry->created_at?->toIso8601String(),
                ])
            : [];

        $recentActivities = $user->can('audit.view')
            ? Activity::query()
                ->with('causer:id,name')
                ->latest()
                ->limit(6)
                ->get()
                ->map(static fn (Activity $activity): array => [
                    'id' => $activity->id,
                    'log_name' => $activity->log_name,
                    'description' => $activity->description,
                    'event' => $activity->event,
                    'causer_name' => $activity->causer?->name ?? 'Sistem',
                    'created_at' => $activity->created_at?->toIso8601String(),
                ])
            : [];

        return Inertia::render('admin/Dashboard', [
            'metrics' => $metrics,
            'programDistribution' => $programDistribution,
            'legalityStatus' => $profile ? [
                'npsn' => $profile->npsn,
                'accreditation_grade' => $profile->accreditation_grade,
                'accreditation_valid_until' => $profile->accreditation_valid_until?->toDateString(),
                'operational_permit_number' => $profile->operational_permit_number,
                'operational_permit_valid_until' => $profile->operational_permit_valid_until?->toDateString(),
                'ppdb_is_open' => $profile->ppdb_is_open,
                'ppdb_active_wave_label' => $profile->ppdb_active_wave_label,
            ] : null,
            'recentInquiries' => $recentInquiries,
            'recentActivities' => $recentActivities,
        ]);
    }
}

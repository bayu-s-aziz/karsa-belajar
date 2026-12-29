<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Alumni\SaveAlumniTracerAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertAlumniTracerRequest;
use App\Models\AlumniTracer;
use App\Models\EducationProgram;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlumniTracerController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()->can('alumni.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat basis data Alumni dan Tracer Study.');
        }

        $activityFilter = (string) $request->string('aktivitas', '');
        $programFilter = $request->integer('program');
        $search = trim((string) $request->string('cari', ''));

        $alumniQuery = Student::query()
            ->where('status', 'lulus')
            ->with([
                'educationProgram:id,name,code',
                'graduationRecord:id,student_id,skl_number,graduation_date,diploma_serial_number',
                'alumniTracer.testimonial:id,is_published',
            ])
            ->when($programFilter > 0, fn ($q) => $q->where('education_program_id', $programFilter))
            ->when($activityFilter === 'belum_diisi', fn ($q) => $q->whereDoesntHave('alumniTracer'))
            ->when(
                $activityFilter !== '' && $activityFilter !== 'belum_diisi',
                fn ($q) => $q->whereHas('alumniTracer', fn ($sub) => $sub->where('activity_status', $activityFilter)),
            )
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('nis_local', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhereHas('alumniTracer', function ($tr) use ($search): void {
                            $tr->where('destination_institution', 'like', "%{$search}%")
                                ->orWhere('position_or_major', 'like', "%{$search}%")
                                ->orWhere('city', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('graduation_date')
            ->orderBy('full_name');

        $alumni = $alumniQuery
            ->paginate(15)
            ->withQueryString()
            ->through(static function (Student $student): array {
                $tracer = $student->alumniTracer;

                return [
                    'id' => $student->id,
                    'nis_local' => $student->nis_local,
                    'nisn' => $student->nisn,
                    'full_name' => $student->full_name,
                    'phone' => $student->phone,
                    'program_name' => $student->educationProgram?->name ?? '-',
                    'graduation_date' => $student->graduation_date?->toDateString()
                        ?? $student->graduationRecord?->graduation_date?->toDateString(),
                    'skl_number' => $student->graduationRecord?->skl_number,
                    'diploma_serial_number' => $student->graduationRecord?->diploma_serial_number,
                    'tracer' => $tracer ? [
                        'id' => $tracer->id,
                        'graduation_year' => $tracer->graduation_year,
                        'activity_status' => $tracer->activity_status,
                        'destination_institution' => $tracer->destination_institution,
                        'position_or_major' => $tracer->position_or_major,
                        'city' => $tracer->city,
                        'skill_relevance' => $tracer->skill_relevance,
                        'income_bracket' => $tracer->income_bracket,
                        'contact_phone' => $tracer->contact_phone,
                        'testimonial_quote' => $tracer->testimonial_quote,
                        'is_featured_testimonial' => (bool) $tracer->is_featured_testimonial,
                        'testimonial_published' => (bool) ($tracer->testimonial?->is_published ?? false),
                        'recorded_at' => $tracer->recorded_at?->toDateString(),
                    ] : null,
                ];
            });

        $totalAlumni = Student::query()->where('status', 'lulus')->count();
        $trackedCount = AlumniTracer::query()->count();

        $activityCountsRaw = AlumniTracer::query()
            ->selectRaw('activity_status, COUNT(*) as total')
            ->groupBy('activity_status')
            ->pluck('total', 'activity_status')
            ->all();

        $activityOrder = [
            'lanjut_pendidikan' => 'Lanjut Pendidikan / Kuliah',
            'bekerja' => 'Bekerja / Karyawan',
            'wirausaha' => 'Wirausaha / UMKM',
            'mencari_kerja' => 'Mencari Kerja',
            'lainnya' => 'Lainnya',
        ];

        $distribution = [];
        foreach ($activityOrder as $key => $label) {
            $distribution[] = [
                'status' => $key,
                'label' => $label,
                'count' => (int) ($activityCountsRaw[$key] ?? 0),
            ];
        }

        $relevanceRaw = AlumniTracer::query()
            ->selectRaw('skill_relevance, COUNT(*) as total')
            ->groupBy('skill_relevance')
            ->pluck('total', 'skill_relevance')
            ->all();

        return Inertia::render('admin/Alumni/TracerIndex', [
            'canManage' => $request->user()->can('alumni.manage'),
            'filters' => [
                'aktivitas' => $activityFilter,
                'program' => $programFilter ?: '',
                'cari' => $search,
            ],
            'summary' => [
                'total_alumni' => $totalAlumni,
                'tracked_count' => $trackedCount,
                'response_rate' => $totalAlumni > 0 ? round(($trackedCount / $totalAlumni) * 100, 1) : 0.0,
                'featured_testimonials_count' => AlumniTracer::query()->where('is_featured_testimonial', true)->count(),
                'relevant_skills_count' => (int) (($relevanceRaw['sangat_relevan'] ?? 0) + ($relevanceRaw['relevan'] ?? 0)),
            ],
            'distribution' => $distribution,
            'programs' => EducationProgram::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name'])
                ->all(),
            'alumni' => $alumni,
        ]);
    }

    public function upsert(
        UpsertAlumniTracerRequest $request,
        Student $student,
        SaveAlumniTracerAction $action,
    ): RedirectResponse {
        $tracer = $action->execute($student, $request->validated(), $request->user(), allowWebsiteCuration: true);

        $msg = $tracer->is_featured_testimonial
            ? "Data Tracer Study {$student->full_name} berhasil disimpan dan testimoninya telah ditayangkan ke Website Publik."
            : "Data Tracer Study {$student->full_name} berhasil diperbarui.";

        return back()->with('success', $msg);
    }
}

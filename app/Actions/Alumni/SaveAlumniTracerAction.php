<?php

namespace App\Actions\Alumni;

use App\Models\AlumniTestimonial;
use App\Models\AlumniTracer;
use App\Models\Student;
use App\Models\User;
use App\Services\PublicSiteCacheService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAlumniTracerAction
{
    public function __construct(
        private readonly PublicSiteCacheService $publicCache,
    ) {}

    /**
     * @param  array{
     *     graduation_year?: ?int,
     *     activity_status: string,
     *     destination_institution?: ?string,
     *     position_or_major?: ?string,
     *     city?: ?string,
     *     skill_relevance?: ?string,
     *     income_bracket?: ?string,
     *     contact_phone?: ?string,
     *     testimonial_quote?: ?string,
     *     publish_to_website?: bool
     * }  $data
     */
    public function execute(Student $student, array $data, User $actor, bool $allowWebsiteCuration = true): AlumniTracer
    {
        if ($student->status !== 'lulus') {
            throw ValidationException::withMessages([
                'student_id' => 'Data Tracer Study hanya dapat dicatat bagi Warga Belajar yang telah berstatus Lulus (Alumni).',
            ]);
        }

        $student->loadMissing('educationProgram');

        return DB::transaction(function () use ($student, $data, $actor, $allowWebsiteCuration): AlumniTracer {
            $gradYear = isset($data['graduation_year']) && $data['graduation_year']
                ? (int) $data['graduation_year']
                : ($student->graduation_date ? (int) $student->graduation_date->format('Y') : (int) now()->year);

            $quote = isset($data['testimonial_quote']) && trim((string) $data['testimonial_quote']) !== ''
                ? trim((string) $data['testimonial_quote'])
                : null;

            $wantPublish = $allowWebsiteCuration && (bool) ($data['publish_to_website'] ?? false) && $quote !== null;

            $existing = AlumniTracer::query()->where('student_id', $student->id)->first();
            $testimonialId = $existing?->alumni_testimonial_id;

            if ($wantPublish) {
                $occupationSummary = trim(implode(' — ', array_filter([
                    $data['position_or_major'] ?? null,
                    $data['destination_institution'] ?? null,
                ])));
                if ($occupationSummary === '') {
                    $occupationSummary = self::activityLabel($data['activity_status']);
                }

                $programLabel = sprintf(
                    'Alumni %s (%d)',
                    $student->educationProgram?->name ?? 'Pendidikan Kesetaraan',
                    $gradYear,
                );

                $testimonial = $testimonialId
                    ? AlumniTestimonial::query()->find($testimonialId)
                    : AlumniTestimonial::query()->where('student_id', $student->id)->first();

                if ($testimonial) {
                    $testimonial->update([
                        'alumni_name' => $student->full_name,
                        'program_label' => $programLabel,
                        'current_occupation_or_campus' => $occupationSummary,
                        'quote_text' => $quote,
                        'is_published' => true,
                        'sort_order' => 1,
                        'curated_by' => $actor->id,
                    ]);
                } else {
                    $testimonial = AlumniTestimonial::query()->create([
                        'student_id' => $student->id,
                        'alumni_name' => $student->full_name,
                        'program_label' => $programLabel,
                        'current_occupation_or_campus' => $occupationSummary,
                        'quote_text' => $quote,
                        'is_published' => true,
                        'sort_order' => 1,
                        'curated_by' => $actor->id,
                    ]);
                }

                $testimonialId = $testimonial->id;
                $this->publicCache->clear();
            } elseif ($allowWebsiteCuration && $testimonialId) {
                AlumniTestimonial::query()
                    ->where('id', $testimonialId)
                    ->update(['is_published' => false]);
                $this->publicCache->clear();
            }

            $tracer = AlumniTracer::query()->updateOrCreate(
                ['student_id' => $student->id],
                [
                    'graduation_year' => $gradYear,
                    'activity_status' => $data['activity_status'],
                    'destination_institution' => isset($data['destination_institution']) && trim((string) $data['destination_institution']) !== '' ? trim((string) $data['destination_institution']) : null,
                    'position_or_major' => isset($data['position_or_major']) && trim((string) $data['position_or_major']) !== '' ? trim((string) $data['position_or_major']) : null,
                    'city' => isset($data['city']) && trim((string) $data['city']) !== '' ? trim((string) $data['city']) : null,
                    'skill_relevance' => $data['skill_relevance'] ?? 'sangat_relevan',
                    'income_bracket' => $data['income_bracket'] ?? null,
                    'contact_phone' => isset($data['contact_phone']) && trim((string) $data['contact_phone']) !== '' ? trim((string) $data['contact_phone']) : $student->phone,
                    'testimonial_quote' => $quote,
                    'is_featured_testimonial' => $wantPublish,
                    'alumni_testimonial_id' => $testimonialId,
                    'recorded_at' => now()->toDateString(),
                    'recorded_by' => $actor->id,
                ],
            );

            return $tracer->fresh(['student', 'testimonial']);
        });
    }

    public static function activityLabel(string $status): string
    {
        return match ($status) {
            'lanjut_pendidikan' => 'Melanjutkan Pendidikan / Kuliah',
            'bekerja' => 'Bekerja Profesional / Karyawan',
            'wirausaha' => 'Wirausaha / UMKM Mandiri',
            'mencari_kerja' => 'Persiapan / Mencari Kerja',
            default => 'Kegiatan Keluarga / Sosial Masyarakat',
        };
    }
}

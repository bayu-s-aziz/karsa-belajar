<?php

namespace App\Providers;

use App\Models\ClassSchedule;
use App\Models\EducationProgram;
use App\Models\Facility;
use App\Models\FacilityBooking;
use App\Models\GraduationRecord;
use App\Models\InstitutionProfile;
use App\Models\LearningAssignment;
use App\Models\LearningModule;
use App\Models\OfficialLetter;
use App\Models\PpdbApplication;
use App\Models\PpdbWave;
use App\Models\PrivateDocument;
use App\Models\PublicInquiry;
use App\Models\SemesterReport;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Models\StudentScholarship;
use App\Models\StudyGroup;
use App\Models\SubjectAssessment;
use App\Models\TbmCollection;
use App\Models\TeachingJournal;
use App\Models\Tutor;
use App\Models\User;
use App\Policies\ClassSchedulePolicy;
use App\Policies\EducationProgramPolicy;
use App\Policies\FacilityBookingPolicy;
use App\Policies\FacilityPolicy;
use App\Policies\GraduationRecordPolicy;
use App\Policies\InstitutionProfilePolicy;
use App\Policies\LearningAssignmentPolicy;
use App\Policies\LearningModulePolicy;
use App\Policies\OfficialLetterPolicy;
use App\Policies\PpdbApplicationPolicy;
use App\Policies\PpdbWavePolicy;
use App\Policies\PrivateDocumentPolicy;
use App\Policies\PublicInquiryPolicy;
use App\Policies\SemesterReportPolicy;
use App\Policies\StudentPaymentPolicy;
use App\Policies\StudentPolicy;
use App\Policies\StudentScholarshipPolicy;
use App\Policies\StudyGroupPolicy;
use App\Policies\SubjectAssessmentPolicy;
use App\Policies\TbmCollectionPolicy;
use App\Policies\TeachingJournalPolicy;
use App\Policies\TutorPolicy;
use App\Policies\UserPolicy;
use App\Services\PublicSiteCacheService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Date::use(CarbonImmutable::class);
        JsonResource::withoutWrapping();

        Gate::policy(PrivateDocument::class, PrivateDocumentPolicy::class);
        Gate::policy(InstitutionProfile::class, InstitutionProfilePolicy::class);
        Gate::policy(EducationProgram::class, EducationProgramPolicy::class);
        Gate::policy(Facility::class, FacilityPolicy::class);
        Gate::policy(FacilityBooking::class, FacilityBookingPolicy::class);
        Gate::policy(TbmCollection::class, TbmCollectionPolicy::class);
        Gate::policy(PublicInquiry::class, PublicInquiryPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(PpdbApplication::class, PpdbApplicationPolicy::class);
        Gate::policy(PpdbWave::class, PpdbWavePolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Tutor::class, TutorPolicy::class);
        Gate::policy(StudyGroup::class, StudyGroupPolicy::class);
        Gate::policy(ClassSchedule::class, ClassSchedulePolicy::class);
        Gate::policy(TeachingJournal::class, TeachingJournalPolicy::class);
        Gate::policy(LearningModule::class, LearningModulePolicy::class);
        Gate::policy(LearningAssignment::class, LearningAssignmentPolicy::class);
        Gate::policy(SubjectAssessment::class, SubjectAssessmentPolicy::class);
        Gate::policy(SemesterReport::class, SemesterReportPolicy::class);
        Gate::policy(GraduationRecord::class, GraduationRecordPolicy::class);
        Gate::policy(StudentPayment::class, StudentPaymentPolicy::class);
        Gate::policy(StudentScholarship::class, StudentScholarshipPolicy::class);
        Gate::policy(OfficialLetter::class, OfficialLetterPolicy::class);

        Gate::define('manage-cms', static fn (User $user): bool => $user->can('cms.manage'));
        Gate::define('view-audit-logs', static fn (User $user): bool => $user->can('audit.view'));

        InstitutionProfile::saved(static fn () => app(PublicSiteCacheService::class)->clear());
        EducationProgram::saved(static fn () => app(PublicSiteCacheService::class)->clear());
        EducationProgram::deleted(static fn () => app(PublicSiteCacheService::class)->clear());

        RateLimiter::for('login', static function (Request $request): Limit {
            $identity = strtolower((string) $request->input('identity', ''));

            return Limit::perMinute(5)->by($identity.'|'.$request->ip());
        });

        RateLimiter::for('public-contact', static function (Request $request): Limit {
            return Limit::perMinutes(10, 5)->by((string) $request->ip());
        });

        RateLimiter::for('public-verify', static function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) $request->ip());
        });

        RateLimiter::for('public-ppdb', static function (Request $request): Limit {
            return Limit::perMinutes(30, 5)->by((string) $request->ip());
        });

        RateLimiter::for('public-ppdb-check', static function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) $request->ip());
        });
    }
}

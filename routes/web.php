<?php

use App\Http\Controllers\Admin\AcademicPeriodController;
use App\Http\Controllers\Admin\AlumniTracerController;
use App\Http\Controllers\Admin\AttendanceMonitoringController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BillingAndPaymentController;
use App\Http\Controllers\Admin\BopManagementController;
use App\Http\Controllers\Admin\ClassScheduleController;
use App\Http\Controllers\Admin\Cms\AlumniTestimonialController;
use App\Http\Controllers\Admin\Cms\CmsAlbumController;
use App\Http\Controllers\Admin\Cms\CmsCategoryController;
use App\Http\Controllers\Admin\Cms\CmsDownloadController;
use App\Http\Controllers\Admin\Cms\CmsEventController;
use App\Http\Controllers\Admin\Cms\CmsFaqController;
use App\Http\Controllers\Admin\Cms\CmsPostController;
use App\Http\Controllers\Admin\CurriculumController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EducationProgramController;
use App\Http\Controllers\Admin\EraporController;
use App\Http\Controllers\Admin\ExportCenterController;
use App\Http\Controllers\Admin\FacilityController;
use App\Http\Controllers\Admin\InstitutionProfileController;
use App\Http\Controllers\Admin\LedgerAndBkuController;
use App\Http\Controllers\Admin\OfficialLetterController;
use App\Http\Controllers\Admin\PpdbManagementController;
use App\Http\Controllers\Admin\PublicInquiryController;
use App\Http\Controllers\Admin\ScholarshipController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudyGroupController;
use App\Http\Controllers\Admin\TutorController;
use App\Http\Controllers\Admin\UpkAndGraduationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AccountProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Belajar\DashboardController as BelajarDashboardController;
use App\Http\Controllers\Belajar\FinancePortalController as BelajarFinancePortalController;
use App\Http\Controllers\Belajar\GradeAndReportController as BelajarGradeAndReportController;
use App\Http\Controllers\Belajar\LearningMaterialController as BelajarLearningMaterialController;
use App\Http\Controllers\Belajar\LetterAndAlumniController as BelajarLetterAndAlumniController;
use App\Http\Controllers\Belajar\ScheduleAttendanceController as BelajarScheduleAttendanceController;
use App\Http\Controllers\Belajar\TbmCatalogController;
use App\Http\Controllers\PrivateMediaController;
use App\Http\Controllers\PublicSite\ContactPageController;
use App\Http\Controllers\PublicSite\DocumentVerificationController;
use App\Http\Controllers\PublicSite\DownloadPageController;
use App\Http\Controllers\PublicSite\EventPageController;
use App\Http\Controllers\PublicSite\FaqPageController;
use App\Http\Controllers\PublicSite\GalleryPageController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\InstitutionProfilePageController;
use App\Http\Controllers\PublicSite\PostPageController;
use App\Http\Controllers\PublicSite\PpdbController;
use App\Http\Controllers\PublicSite\PpdbStatusController;
use App\Http\Controllers\PublicSite\ProgramPageController;
use App\Http\Controllers\PublicSite\SitemapController;
use App\Http\Controllers\Tutor\AssessmentController as TutorAssessmentController;
use App\Http\Controllers\Tutor\AssignmentLetterController as TutorAssignmentLetterController;
use App\Http\Controllers\Tutor\DashboardController as TutorDashboardController;
use App\Http\Controllers\Tutor\FacilityBookingController as TutorFacilityBookingController;
use App\Http\Controllers\Tutor\JournalAttendanceController as TutorJournalAttendanceController;
use App\Http\Controllers\Tutor\LearningMaterialController as TutorLearningMaterialController;
use App\Http\Controllers\Tutor\ScheduleController as TutorScheduleController;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

/*
|--------------------------------------------------------------------------
| Website Publik PKBM Karsa Belajar
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('public.home');
Route::get('/profil', InstitutionProfilePageController::class)->name('public.profile');
Route::get('/program', [ProgramPageController::class, 'index'])->name('public.programs.index');
Route::get('/program/{program:slug}', [ProgramPageController::class, 'show'])->name('public.programs.show');
Route::get('/berita', [PostPageController::class, 'index'])->name('public.posts.index');
Route::get('/berita/{post:slug}', [PostPageController::class, 'show'])->name('public.posts.show');
Route::get('/agenda', EventPageController::class)->name('public.events.index');
Route::get('/galeri', GalleryPageController::class)->name('public.gallery.index');
Route::get('/unduhan', [DownloadPageController::class, 'index'])->name('public.downloads.index');
Route::get('/unduhan/{download:slug}/berkas', [DownloadPageController::class, 'download'])->name('public.downloads.file');
Route::get('/faq', FaqPageController::class)->name('public.faq.index');
Route::get('/kontak', [ContactPageController::class, 'index'])->name('public.contact.index');
Route::post('/kontak', [ContactPageController::class, 'store'])
    ->middleware([ProtectAgainstSpam::class, 'throttle:public-contact'])
    ->name('public.contact.store');

Route::get('/ppdb', [PpdbController::class, 'create'])->name('public.ppdb.info');
Route::post('/ppdb', [PpdbController::class, 'store'])
    ->middleware([ProtectAgainstSpam::class, 'throttle:public-ppdb'])
    ->name('public.ppdb.store');
Route::get('/ppdb/cek-status', [PpdbStatusController::class, 'index'])->name('public.ppdb.status.index');
Route::post('/ppdb/cek-status', [PpdbStatusController::class, 'check'])
    ->middleware('throttle:public-ppdb-check')
    ->name('public.ppdb.status.check');
Route::post('/ppdb/cek-status/{registrationNumber}/revisi', [PpdbStatusController::class, 'reupload'])
    ->middleware('throttle:public-ppdb')
    ->name('public.ppdb.status.reupload');
Route::get('/ppdb/bukti/{registrationNumber}', [PpdbStatusController::class, 'proofPdf'])
    ->middleware('signed')
    ->name('public.ppdb.proof-pdf');

Route::get('/verifikasi', [DocumentVerificationController::class, 'index'])
    ->middleware('throttle:public-verify')
    ->name('public.verification.index');
Route::get('/verifikasi/{code}', [DocumentVerificationController::class, 'show'])
    ->middleware('throttle:public-verify')
    ->name('public.verification.show');
Route::get('/sitemap.xml', SitemapController::class)->name('public.sitemap');

/*
|--------------------------------------------------------------------------
| Autentikasi & Profil Akun
|--------------------------------------------------------------------------
*/
Route::redirect('/masuk', '/login', 301);

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/akun/profil', [AccountProfileController::class, 'edit'])->name('account.profile.edit');
    Route::put('/akun/profil', [AccountProfileController::class, 'update'])->name('account.profile.update');
    Route::put('/akun/kata-sandi', [AccountProfileController::class, 'updatePassword'])->name('account.password.update');

    /*
    |--------------------------------------------------------------------------
    | Penyaluran Dokumen Privat (Temporary Signed URL + Policy)
    |--------------------------------------------------------------------------
    */
    Route::get('/dokumen-privat/{privateDocument:uuid}', [PrivateMediaController::class, 'show'])
        ->middleware('signed')
        ->name('private-documents.show');
});

/*
|--------------------------------------------------------------------------
| Workspace Manajemen (/admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'portal:admin'])
    ->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/profil-lembaga', [InstitutionProfileController::class, 'edit'])->name('institution.edit');
        Route::post('/profil-lembaga', [InstitutionProfileController::class, 'update'])->name('institution.update');
        Route::get('/profil-lembaga/contoh-kop-pdf', [InstitutionProfileController::class, 'specimenPdf'])->name('institution.specimen-pdf');

        Route::get('/program-pendidikan', [EducationProgramController::class, 'index'])->name('programs.index');
        Route::post('/program-pendidikan', [EducationProgramController::class, 'store'])->name('programs.store');
        Route::post('/program-pendidikan/{program}', [EducationProgramController::class, 'update'])->name('programs.update');
        Route::delete('/program-pendidikan/{program}', [EducationProgramController::class, 'destroy'])->name('programs.destroy');

        /*
        |--------------------------------------------------------------------------
        | Modul C & D: PPDB, Buku Induk Warga Belajar, Rombel & Tutor/PTK
        |--------------------------------------------------------------------------
        */
        Route::get('/ppdb', [PpdbManagementController::class, 'index'])->name('ppdb.index');
        Route::get('/ppdb/tambah', [PpdbManagementController::class, 'createOffline'])->name('ppdb.offline.create');
        Route::post('/ppdb/tambah', [PpdbManagementController::class, 'storeOffline'])->name('ppdb.offline.store');
        Route::post('/ppdb/gelombang', [PpdbManagementController::class, 'storeWave'])->name('ppdb.waves.store');
        Route::put('/ppdb/gelombang/{wave}', [PpdbManagementController::class, 'updateWave'])->name('ppdb.waves.update');
        Route::get('/ppdb/{application}', [PpdbManagementController::class, 'show'])->name('ppdb.show');
        Route::post('/ppdb/{application}/verifikasi', [PpdbManagementController::class, 'verify'])->name('ppdb.verify');
        Route::post('/ppdb/{application}/konversi', [PpdbManagementController::class, 'convert'])->name('ppdb.convert');
        Route::get('/ppdb/{application}/bukti-pdf', [PpdbManagementController::class, 'proofPdf'])->name('ppdb.proof-pdf');

        Route::get('/warga-belajar', [StudentController::class, 'index'])->name('students.index');
        Route::post('/warga-belajar', [StudentController::class, 'store'])->name('students.store');
        Route::get('/warga-belajar/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::put('/warga-belajar/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('/warga-belajar/{student}/mutasi', [StudentController::class, 'mutateStatus'])->name('students.mutate-status');
        Route::post('/warga-belajar/{student}/wali', [StudentController::class, 'storeGuardian'])->name('students.guardians.store');
        Route::delete('/warga-belajar/wali/{guardian}', [StudentController::class, 'destroyGuardian'])->name('students.guardians.destroy');
        Route::post('/warga-belajar/{student}/dokumen', [StudentController::class, 'uploadDocument'])->name('students.documents.store');
        Route::post('/warga-belajar/{student}/akun-portal', [StudentController::class, 'syncPortalAccount'])->name('students.portal-account.sync');

        Route::get('/tutor', [TutorController::class, 'index'])->name('tutors.index');
        Route::post('/tutor', [TutorController::class, 'store'])->name('tutors.store');
        Route::get('/tutor/{tutor}', [TutorController::class, 'show'])->name('tutors.show');
        Route::post('/tutor/{tutor}', [TutorController::class, 'update'])->name('tutors.update');
        Route::delete('/tutor/{tutor}', [TutorController::class, 'destroy'])->name('tutors.destroy');
        Route::post('/tutor/{tutor}/akun-portal', [TutorController::class, 'syncPortalAccount'])->name('tutors.portal-account.sync');
        Route::post('/tutor/{tutor}/penugasan', [TutorController::class, 'storeAssignment'])->name('tutors.assignments.store');
        Route::delete('/tutor/{tutor}/penugasan/{assignment}', [TutorController::class, 'destroyAssignment'])->name('tutors.assignments.destroy');
        Route::post('/mata-pelajaran', [TutorController::class, 'storeSubject'])->name('subjects.store');

        Route::get('/rombel', [StudyGroupController::class, 'index'])->name('study-groups.index');
        Route::post('/rombel', [StudyGroupController::class, 'store'])->name('study-groups.store');
        Route::put('/rombel/{studyGroup}', [StudyGroupController::class, 'update'])->name('study-groups.update');
        Route::delete('/rombel/{studyGroup}', [StudyGroupController::class, 'destroy'])->name('study-groups.destroy');

        /*
        |--------------------------------------------------------------------------
        | Modul E: Akademik Kesetaraan, Kurikulum Merdeka, SKK, Jadwal & Presensi
        |--------------------------------------------------------------------------
        */
        Route::get('/akademik/periode', [AcademicPeriodController::class, 'index'])->name('academic-periods.index');
        Route::post('/akademik/tahun-ajaran', [AcademicPeriodController::class, 'storeYear'])->name('academic-years.store');
        Route::put('/akademik/tahun-ajaran/{academicYear}', [AcademicPeriodController::class, 'updateYear'])->name('academic-years.update');
        Route::post('/akademik/tahun-ajaran/{academicYear}/aktifkan', [AcademicPeriodController::class, 'activateYear'])->name('academic-years.activate');
        Route::post('/akademik/semester', [AcademicPeriodController::class, 'storeSemester'])->name('semesters.store');
        Route::put('/akademik/semester/{semester}', [AcademicPeriodController::class, 'updateSemester'])->name('semesters.update');
        Route::post('/akademik/semester/{semester}/aktifkan', [AcademicPeriodController::class, 'activateSemester'])->name('semesters.activate');
        Route::post('/akademik/fase', [AcademicPeriodController::class, 'storeLevel'])->name('program-levels.store');
        Route::put('/akademik/fase/{programLevel}', [AcademicPeriodController::class, 'updateLevel'])->name('program-levels.update');

        Route::get('/akademik/kurikulum', [CurriculumController::class, 'index'])->name('curriculum.index');
        Route::post('/akademik/mata-pelajaran', [CurriculumController::class, 'storeSubject'])->name('curriculum.subjects.store');
        Route::put('/akademik/mata-pelajaran/{subject}', [CurriculumController::class, 'updateSubject'])->name('curriculum.subjects.update');
        Route::delete('/akademik/mata-pelajaran/{subject}', [CurriculumController::class, 'destroySubject'])->name('curriculum.subjects.destroy');
        Route::post('/akademik/alokasi-skk', [CurriculumController::class, 'upsertAllocation'])->name('curriculum.allocations.upsert');
        Route::delete('/akademik/alokasi-skk/{allocation}', [CurriculumController::class, 'destroyAllocation'])->name('curriculum.allocations.destroy');

        Route::get('/akademik/jadwal', [ClassScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/akademik/jadwal', [ClassScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/akademik/jadwal/{schedule}', [ClassScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/akademik/jadwal/{schedule}', [ClassScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/akademik/presensi-jurnal', [AttendanceMonitoringController::class, 'index'])->name('attendance.index');

        /*
        |--------------------------------------------------------------------------
        | Modul F: Penilaian SKK, e-Rapor Kesetaraan, UPK & Kelulusan
        |--------------------------------------------------------------------------
        */
        Route::get('/penilaian-rapor', [EraporController::class, 'index'])->name('erapor.index');
        Route::get('/penilaian-rapor/kelas/{teachingAssignment}', [EraporController::class, 'gradebook'])->name('erapor.gradebook');
        Route::post('/penilaian-rapor/kelas/{teachingAssignment}', [EraporController::class, 'saveGradebook'])->name('erapor.gradebook.save');
        Route::post('/penilaian-rapor/kompilasi', [EraporController::class, 'compile'])->name('erapor.compile');
        Route::post('/penilaian-rapor/terbitkan-massal', [EraporController::class, 'publishBulk'])->name('erapor.publish-bulk');
        Route::get('/penilaian-rapor/{report}', [EraporController::class, 'show'])->name('erapor.show');
        Route::post('/penilaian-rapor/{report}/terbitkan', [EraporController::class, 'publish'])->name('erapor.publish');
        Route::post('/penilaian-rapor/{report}/cabut', [EraporController::class, 'revoke'])->name('erapor.revoke');
        Route::get('/penilaian-rapor/{report}/pdf', [EraporController::class, 'pdf'])->name('erapor.pdf');

        Route::get('/kelulusan-upk', [UpkAndGraduationController::class, 'index'])->name('upk-graduation.index');
        Route::post('/kelulusan-upk/nilai-upk', [UpkAndGraduationController::class, 'saveUpk'])->name('upk-graduation.save-upk');
        Route::post('/kelulusan-upk/kenaikan-fase', [UpkAndGraduationController::class, 'promoteMass'])->name('upk-graduation.promote-mass');
        Route::post('/kelulusan-upk/tetapkan-lulus', [UpkAndGraduationController::class, 'graduateMass'])->name('upk-graduation.graduate-mass');
        Route::put('/kelulusan-upk/ijazah/{graduationRecord}', [UpkAndGraduationController::class, 'updateDiploma'])->name('upk-graduation.update-diploma');
        Route::get('/kelulusan-upk/skl/{graduationRecord}/pdf', [UpkAndGraduationController::class, 'sklPdf'])->name('upk-graduation.skl-pdf');

        /*
        |--------------------------------------------------------------------------
        | Modul G: Keuangan ISAK 335, Tagihan, Beasiswa & Pelaporan BOP Kesetaraan
        |--------------------------------------------------------------------------
        */
        Route::prefix('keuangan')->name('finance.')->group(function (): void {
            Route::get('/tagihan', [BillingAndPaymentController::class, 'index'])->name('billing.index');
            Route::post('/komponen-biaya', [BillingAndPaymentController::class, 'storeFeeComponent'])->name('fee-components.store');
            Route::put('/komponen-biaya/{feeComponent}', [BillingAndPaymentController::class, 'updateFeeComponent'])->name('fee-components.update');
            Route::post('/tagihan/terbitkan', [BillingAndPaymentController::class, 'issueInvoices'])->name('invoices.issue');
            Route::post('/pembayaran', [BillingAndPaymentController::class, 'recordPayment'])->name('payments.record');
            Route::post('/pembayaran/{payment}/verifikasi', [BillingAndPaymentController::class, 'confirmPayment'])->name('payments.confirm');
            Route::post('/pembayaran/{payment}/tolak', [BillingAndPaymentController::class, 'rejectPayment'])->name('payments.reject');
            Route::post('/pembayaran/{payment}/batal', [BillingAndPaymentController::class, 'reversePayment'])->name('payments.reverse');
            Route::get('/pembayaran/{payment}/kuitansi-pdf', [BillingAndPaymentController::class, 'receiptPdf'])->name('payments.receipt-pdf');

            Route::get('/beasiswa', [ScholarshipController::class, 'index'])->name('scholarships.index');
            Route::post('/beasiswa', [ScholarshipController::class, 'store'])->name('scholarships.store');
            Route::post('/beasiswa/{scholarship}/keputusan', [ScholarshipController::class, 'decide'])->name('scholarships.decide');
            Route::post('/beasiswa/{scholarship}/terapkan-tagihan', [ScholarshipController::class, 'applyToOpenInvoices'])->name('scholarships.apply');

            Route::get('/bop', [BopManagementController::class, 'index'])->name('bop.index');
            Route::post('/bop/rkas', [BopManagementController::class, 'storeBudgetItem'])->name('bop.rkas.store');
            Route::put('/bop/rkas/{budgetItem}', [BopManagementController::class, 'updateBudgetItem'])->name('bop.rkas.update');
            Route::post('/bop/pencairan', [BopManagementController::class, 'storeGrantReceipt'])->name('bop.grants.store');
            Route::post('/bop/belanja', [BopManagementController::class, 'storeExpenditure'])->name('bop.expenditures.store');
            Route::post('/bop/belanja/{expenditure}/batal', [BopManagementController::class, 'reverseExpenditure'])->name('bop.expenditures.reverse');
            Route::get('/bop/spj-pdf', [BopManagementController::class, 'spjPdf'])->name('bop.spj-pdf');
            Route::get('/bop/spj-excel', [BopManagementController::class, 'spjExcel'])->name('bop.spj-excel');

            Route::get('/kas-jurnal', [LedgerAndBkuController::class, 'index'])->name('ledger.index');
            Route::post('/kas-jurnal/kas-masuk', [LedgerAndBkuController::class, 'storeGeneralReceipt'])->name('ledger.general-receipt');
            Route::get('/kas-jurnal/bku-pdf', [LedgerAndBkuController::class, 'bkuPdf'])->name('ledger.bku-pdf');
            Route::get('/kas-jurnal/bku-excel', [LedgerAndBkuController::class, 'bkuExcel'])->name('ledger.bku-excel');
        });

        /*
        |--------------------------------------------------------------------------
        | Modul H & I: Persuratan Otomatis, Alumni & Tracer Study, Pusat Ekspor
        |--------------------------------------------------------------------------
        */
        Route::get('/persuratan', [OfficialLetterController::class, 'index'])->name('letters.index');
        Route::post('/persuratan', [OfficialLetterController::class, 'store'])->name('letters.store');
        Route::post('/persuratan/pengajuan/{letterRequest}/proses', [OfficialLetterController::class, 'reviewRequest'])->name('letters.requests.review');
        Route::post('/persuratan/{letter}/cabut', [OfficialLetterController::class, 'revoke'])->name('letters.revoke');
        Route::get('/persuratan/{letter}/pdf', [OfficialLetterController::class, 'pdf'])->name('letters.pdf');

        Route::get('/alumni-tracer', [AlumniTracerController::class, 'index'])->name('alumni.index');
        Route::post('/alumni-tracer/{student}', [AlumniTracerController::class, 'upsert'])->name('alumni.upsert');

        Route::prefix('ekspor')->name('exports.')->group(function (): void {
            Route::get('/', [ExportCenterController::class, 'index'])->name('index');
            Route::get('/dapodik-excel', [ExportCenterController::class, 'dapodikExcel'])->name('dapodik-excel');
            Route::get('/dapodik-csv', [ExportCenterController::class, 'dapodikCsv'])->name('dapodik-csv');
            Route::get('/peserta-upk-excel', [ExportCenterController::class, 'upkExcel'])->name('upk-excel');
            Route::get('/peserta-upk-pdf', [ExportCenterController::class, 'upkPdf'])->name('upk-pdf');
            Route::get('/akreditasi-banpdm-excel', [ExportCenterController::class, 'accreditationExcel'])->name('accreditation-excel');
            Route::get('/akreditasi-banpdm-pdf', [ExportCenterController::class, 'accreditationPdf'])->name('accreditation-pdf');
        });

        Route::get('/sarpras', [FacilityController::class, 'index'])->name('facilities.index');
        Route::post('/sarpras', [FacilityController::class, 'store'])->name('facilities.store');
        Route::put('/sarpras/{facility}', [FacilityController::class, 'update'])->name('facilities.update');
        Route::delete('/sarpras/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');
        Route::post('/sarpras/pemakaian', [FacilityController::class, 'storeBooking'])->name('facilities.bookings.store');
        Route::patch('/sarpras/pemakaian/{booking}', [FacilityController::class, 'decideBooking'])->name('facilities.bookings.decide');
        Route::post('/sarpras/tbm', [FacilityController::class, 'storeTbm'])->name('facilities.tbm.store');
        Route::put('/sarpras/tbm/{tbmCollection}', [FacilityController::class, 'updateTbm'])->name('facilities.tbm.update');
        Route::delete('/sarpras/tbm/{tbmCollection}', [FacilityController::class, 'destroyTbm'])->name('facilities.tbm.destroy');

        Route::prefix('cms')->name('cms.')->group(function (): void {
            Route::get('/kategori', [CmsCategoryController::class, 'index'])->name('categories.index');
            Route::post('/kategori', [CmsCategoryController::class, 'store'])->name('categories.store');
            Route::put('/kategori/{category}', [CmsCategoryController::class, 'update'])->name('categories.update');
            Route::delete('/kategori/{category}', [CmsCategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/artikel', [CmsPostController::class, 'index'])->name('posts.index');
            Route::post('/artikel', [CmsPostController::class, 'store'])->name('posts.store');
            Route::post('/artikel/{post}', [CmsPostController::class, 'update'])->name('posts.update');
            Route::delete('/artikel/{post}', [CmsPostController::class, 'destroy'])->name('posts.destroy');

            Route::get('/agenda', [CmsEventController::class, 'index'])->name('events.index');
            Route::post('/agenda', [CmsEventController::class, 'store'])->name('events.store');
            Route::put('/agenda/{event}', [CmsEventController::class, 'update'])->name('events.update');
            Route::delete('/agenda/{event}', [CmsEventController::class, 'destroy'])->name('events.destroy');

            Route::get('/galeri', [CmsAlbumController::class, 'index'])->name('albums.index');
            Route::post('/galeri', [CmsAlbumController::class, 'store'])->name('albums.store');
            Route::put('/galeri/{album}', [CmsAlbumController::class, 'update'])->name('albums.update');
            Route::delete('/galeri/{album}', [CmsAlbumController::class, 'destroy'])->name('albums.destroy');
            Route::post('/galeri/{album}/foto', [CmsAlbumController::class, 'storePhoto'])->name('albums.photos.store');
            Route::delete('/galeri/foto/{photo}', [CmsAlbumController::class, 'destroyPhoto'])->name('albums.photos.destroy');

            Route::get('/unduhan', [CmsDownloadController::class, 'index'])->name('downloads.index');
            Route::post('/unduhan', [CmsDownloadController::class, 'store'])->name('downloads.store');
            Route::post('/unduhan/{download}', [CmsDownloadController::class, 'update'])->name('downloads.update');
            Route::delete('/unduhan/{download}', [CmsDownloadController::class, 'destroy'])->name('downloads.destroy');

            Route::get('/faq', [CmsFaqController::class, 'index'])->name('faqs.index');
            Route::post('/faq', [CmsFaqController::class, 'store'])->name('faqs.store');
            Route::put('/faq/{faq}', [CmsFaqController::class, 'update'])->name('faqs.update');
            Route::delete('/faq/{faq}', [CmsFaqController::class, 'destroy'])->name('faqs.destroy');

            Route::get('/testimoni', [AlumniTestimonialController::class, 'index'])->name('testimonials.index');
            Route::post('/testimoni', [AlumniTestimonialController::class, 'store'])->name('testimonials.store');
            Route::put('/testimoni/{testimonial}', [AlumniTestimonialController::class, 'update'])->name('testimonials.update');
            Route::delete('/testimoni/{testimonial}', [AlumniTestimonialController::class, 'destroy'])->name('testimonials.destroy');
        });

        Route::get('/kotak-pesan', [PublicInquiryController::class, 'index'])->name('inquiries.index');
        Route::patch('/kotak-pesan/{inquiry}', [PublicInquiryController::class, 'update'])->name('inquiries.update');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/audit-log', AuditLogController::class)->name('audit-logs.index');
    });

/*
|--------------------------------------------------------------------------
| Workspace Pendidik / Tutor (/tutor)
|--------------------------------------------------------------------------
*/
Route::prefix('tutor')
    ->name('tutor.')
    ->middleware(['auth', 'portal:tutor'])
    ->group(function (): void {
        Route::get('/', TutorDashboardController::class)->name('dashboard');
        Route::get('/jadwal', [TutorScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/jurnal', [TutorJournalAttendanceController::class, 'index'])->name('journals.index');
        Route::get('/jurnal/tambah', [TutorJournalAttendanceController::class, 'create'])->name('journals.create');
        Route::post('/jurnal', [TutorJournalAttendanceController::class, 'store'])->name('journals.store');
        Route::get('/jurnal/{journal}/ubah', [TutorJournalAttendanceController::class, 'edit'])->name('journals.edit');
        Route::put('/jurnal/{journal}', [TutorJournalAttendanceController::class, 'update'])->name('journals.update');

        Route::get('/modul-tugas', [TutorLearningMaterialController::class, 'index'])->name('materials.index');
        Route::post('/modul', [TutorLearningMaterialController::class, 'storeModule'])->name('modules.store');
        Route::post('/modul/{module}', [TutorLearningMaterialController::class, 'updateModule'])->name('modules.update');
        Route::delete('/modul/{module}', [TutorLearningMaterialController::class, 'destroyModule'])->name('modules.destroy');
        Route::post('/tugas', [TutorLearningMaterialController::class, 'storeAssignment'])->name('assignments.store');
        Route::post('/tugas/{assignment}', [TutorLearningMaterialController::class, 'updateAssignment'])->name('assignments.update');
        Route::delete('/tugas/{assignment}', [TutorLearningMaterialController::class, 'destroyAssignment'])->name('assignments.destroy');
        Route::get('/tugas/{assignment}', [TutorLearningMaterialController::class, 'showAssignment'])->name('assignments.show');
        Route::post('/tugas/{assignment}/penilaian/{submission}', [TutorLearningMaterialController::class, 'gradeSubmission'])->name('assignments.grade');

        Route::get('/penilaian', [TutorAssessmentController::class, 'index'])->name('assessments.index');
        Route::get('/penilaian/kelas/{teachingAssignment}', [TutorAssessmentController::class, 'gradebook'])->name('assessments.gradebook');
        Route::post('/penilaian/kelas/{teachingAssignment}', [TutorAssessmentController::class, 'save'])->name('assessments.save');
        Route::post('/penilaian/wali-rombel/{studyGroup}', [TutorAssessmentController::class, 'saveHomeroomNotes'])->name('assessments.homeroom.save');
        Route::get('/penilaian/rapor/{report}/pdf', [TutorAssessmentController::class, 'eraporPdf'])->name('assessments.erapor.pdf');
        Route::get('/surat-tugas/{letter}/pdf', [TutorAssignmentLetterController::class, 'pdf'])->name('letters.pdf');

        Route::get('/peminjaman-ruang', [TutorFacilityBookingController::class, 'index'])->name('bookings.index');
        Route::post('/peminjaman-ruang', [TutorFacilityBookingController::class, 'store'])->name('bookings.store');
        Route::patch('/peminjaman-ruang/{booking}/batal', [TutorFacilityBookingController::class, 'cancel'])->name('bookings.cancel');
    });

/*
|--------------------------------------------------------------------------
| Portal Warga Belajar & Orang Tua / Wali (/belajar)
|--------------------------------------------------------------------------
*/
Route::prefix('belajar')
    ->name('belajar.')
    ->middleware(['auth', 'portal:belajar'])
    ->group(function (): void {
        Route::get('/', BelajarDashboardController::class)->name('dashboard');
        Route::get('/jadwal-kehadiran', [BelajarScheduleAttendanceController::class, 'index'])->name('schedule-attendance.index');
        Route::get('/modul-tugas', [BelajarLearningMaterialController::class, 'index'])->name('materials.index');
        Route::get('/tugas/{assignment}', [BelajarLearningMaterialController::class, 'showAssignment'])->name('assignments.show');
        Route::post('/tugas/{assignment}/kumpul', [BelajarLearningMaterialController::class, 'submitAssignment'])->name('assignments.submit');
        Route::get('/nilai-rapor', [BelajarGradeAndReportController::class, 'index'])->name('grades.index');
        Route::get('/rapor/{report}/pdf', [BelajarGradeAndReportController::class, 'eraporPdf'])->name('grades.erapor-pdf');
        Route::get('/skl/{graduationRecord}/pdf', [BelajarGradeAndReportController::class, 'sklPdf'])->name('grades.skl-pdf');
        Route::get('/keuangan', [BelajarFinancePortalController::class, 'index'])->name('finance.index');
        Route::post('/keuangan/bukti-bayar', [BelajarFinancePortalController::class, 'submitProof'])->name('finance.submit-proof');
        Route::get('/keuangan/kuitansi/{payment}/pdf', [BelajarFinancePortalController::class, 'receiptPdf'])->name('finance.receipt-pdf');
        Route::get('/persuratan', [BelajarLetterAndAlumniController::class, 'index'])->name('letters.index');
        Route::post('/persuratan/pengajuan', [BelajarLetterAndAlumniController::class, 'storeRequest'])->name('letters.requests.store');
        Route::post('/persuratan/tracer-alumni', [BelajarLetterAndAlumniController::class, 'saveTracer'])->name('letters.tracer.save');
        Route::get('/persuratan/{letter}/pdf', [BelajarLetterAndAlumniController::class, 'pdf'])->name('letters.pdf');
        Route::get('/tbm', TbmCatalogController::class)->name('tbm.index');
    });

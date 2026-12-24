<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\TeacherScoreController;
use App\Http\Controllers\NigerianReportCardController;
use App\Http\Controllers\FormTeacherController;
use App\Http\Controllers\AdminAdmissionEnquiryController;
use App\Http\Controllers\AdminAdmissionFormPaymentController;
use App\Http\Controllers\AdminParentFeedbackController;
use App\Http\Controllers\AdmissionEnquiryController;
use App\Http\Controllers\SchoolVisitRequestController;
use App\Http\Controllers\AdminSchoolVisitRequestController;
use App\Http\Controllers\ParentFeedbackController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AdminParentController;
use App\Http\Controllers\AdminBulkSmsController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AnnouncementImageController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\LearningSessionController;
use App\Http\Controllers\StudentLearningSessionController;
use App\Http\Controllers\AdminFeeClearanceController;
use App\Http\Controllers\BlogPostController;
use App\Http\Controllers\BlogImageController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GalleryAccessController;
use App\Http\Controllers\HomepageNoticeController;
use App\Http\Controllers\TeacherLearnerController;
use App\Http\Controllers\DevelopmentalReportController;
use App\Http\Controllers\BirthdayGreetingController;
use App\Http\Controllers\ClinicController;
use App\Models\Announcement;
use App\Models\GalleryAlbum;
use App\Models\SchoolSettings;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    // Redirect authenticated users to their dashboard
    if (auth()->check()) {
        $user = auth()->user();
        
        if ($user->isStudent()) {
            return redirect()->route('student.dashboard');
        } elseif ($user->isParent()) {
            return redirect()->route('parent.dashboard');
        } elseif ($user->isApplicant()) {
            return redirect()->route('applicant.dashboard');
        } elseif ($user->isNonTeachingStaff()) {
            return redirect()->route('attendance.my');
        } elseif ($user->isNurse()) {
            return redirect()->route('clinic.dashboard');
        } elseif ($user->isBlogManager()) {
            return redirect()->route('admin.blog.index');
        } elseif ($user->isTeacher() || $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
    }
    
    $announcements = Announcement::published()
        ->orderByRaw('COALESCE(published_at, created_at) DESC')
        ->orderByDesc('created_at')
        ->take(6)
        ->get();

    $tickerAnnouncements = Announcement::published()
        ->where('show_in_ticker', true)
        ->homepageOrder()
        ->take(6)
        ->get();

    $galleryAlbums = GalleryAlbum::published()
        ->with('images')
        ->homepageOrder()
        ->take(10)
        ->get();

    $schoolSettings = SchoolSettings::getSettings();

    return view('welcome', compact('announcements', 'tickerAnnouncements', 'galleryAlbums', 'schoolSettings'));
});

Route::get('/apply', [AdmissionEnquiryController::class, 'create'])->name('apply.create');
Route::post('/apply/payment-request', [AdmissionEnquiryController::class, 'requestApplicationCode'])->name('apply.payment-request');
Route::post('/apply/verify-code', [AdmissionEnquiryController::class, 'verifyApplicationCode'])->name('apply.verify-code');
Route::post('/apply', [AdmissionEnquiryController::class, 'submitApplication'])->name('apply.store');
Route::post('/admission-enquiries', [AdmissionEnquiryController::class, 'store'])->name('admission-enquiries.store');
Route::get('/school-visits', [SchoolVisitRequestController::class, 'create'])->name('school-visits.create');
Route::post('/school-visits', [SchoolVisitRequestController::class, 'store'])->middleware('throttle:5,1')->name('school-visits.store');
Route::get('/feedback', [ParentFeedbackController::class, 'create'])->name('feedback.create');
Route::post('/feedback', [ParentFeedbackController::class, 'store'])->middleware('throttle:5,1')->name('feedback.store');
Route::post('/api/staff-attendance/f-g495', [AttendanceController::class, 'staffPush'])->withoutMiddleware('web')->name('staff-attendance.f-g495');
Route::match(['get', 'post'], '/iclock/cdata', [AttendanceController::class, 'admsPush'])->withoutMiddleware('web')->name('staff-attendance.adms');
Route::match(['get', 'post'], '/student/iclock/cdata', [AttendanceController::class, 'studentAdmsPush'])->withoutMiddleware('web')->name('student-attendance.f-g495');
Route::domain(config('services.student_attendance.host'))
    ->match(['get', 'post'], '/iclock/cdata', [AttendanceController::class, 'studentAdmsPush'])
    ->withoutMiddleware('web')
    ->name('student-attendance.f-g495-host');
Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
Route::get('/blog', [BlogPostController::class, 'publicIndex'])->name('blog.index');
Route::get('/blog/{post}', [BlogPostController::class, 'publicShow'])->name('blog.show');
Route::get('/gallery', [GalleryController::class, 'publicIndex'])->name('gallery.public');
Route::get('/blog-images/{path}', [BlogImageController::class, 'show'])
    ->where('path', '.*')
    ->name('blog-images.show');
Route::get('/announcement-images/{path}', [AnnouncementImageController::class, 'show'])
    ->where('path', '.*')
    ->name('announcement-images.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/attendance/my', [AttendanceController::class, 'myAttendance'])->name('attendance.my');

    Route::prefix('clinic')->name('clinic.')->middleware('role:nurse,admin')->group(function () {
        Route::get('/dashboard', [ClinicController::class, 'dashboard'])->name('dashboard');
        Route::get('/records', [ClinicController::class, 'records'])->name('records.index');
        Route::get('/term-health-checks', [ClinicController::class, 'healthChecks'])->name('health-checks.index');
        Route::get('/term-health-checks/recent', [ClinicController::class, 'recentHealthChecks'])->name('health-checks.recent');
        Route::get('/term-health-checks/{check}/edit', [ClinicController::class, 'editHealthCheck'])->name('health-checks.edit');
        Route::put('/term-health-checks/{check}', [ClinicController::class, 'updateHealthCheck'])->name('health-checks.update');
        Route::delete('/term-health-checks/{check}', [ClinicController::class, 'deleteHealthCheck'])->name('health-checks.delete');
        Route::post('/term-health-checks', [ClinicController::class, 'storeHealthCheck'])->name('health-checks.store');
        Route::post('/term-health-checks/batch', [ClinicController::class, 'storeHealthChecks'])->name('health-checks.store-batch');
        Route::get('/students', [ClinicController::class, 'students'])->name('students.index');
        Route::get('/students/{student}', [ClinicController::class, 'student'])->name('students.show');
        Route::get('/visits/create', [ClinicController::class, 'createVisit'])->name('visits.create');
        Route::post('/visits', [ClinicController::class, 'storeVisit'])->name('visits.store');
        Route::get('/visits/{visit}', [ClinicController::class, 'showVisit'])->name('visits.show');
        Route::get('/incidents', [ClinicController::class, 'incidents'])->name('incidents.index');
        Route::get('/incidents/create', [ClinicController::class, 'createIncident'])->name('incidents.create');
        Route::post('/incidents', [ClinicController::class, 'storeIncident'])->name('incidents.store');
        Route::get('/inventory', [ClinicController::class, 'inventory'])->name('inventory.index');
        Route::post('/inventory', [ClinicController::class, 'storeInventoryItem'])->name('inventory.store');
        Route::post('/inventory/{item}/transactions', [ClinicController::class, 'storeInventoryTransaction'])->name('inventory.transactions.store');
        Route::post('/supply-requests', [ClinicController::class, 'storeSupplyRequest'])->name('supply-requests.store');
        Route::put('/supply-requests/{supplyRequest}', [ClinicController::class, 'reviewSupplyRequest'])->name('supply-requests.review');
    });

    Route::prefix('admin/attendance')->name('admin.attendance.')->group(function () {
        Route::get('/f-g495-student-test', [AttendanceController::class, 'studentF495Test'])->name('f-g495-student-test');
        Route::get('/scanner', [AttendanceController::class, 'scanner'])->name('scanner');
        Route::post('/scan', [AttendanceController::class, 'scan'])->name('scan');
        Route::get('/today', [AttendanceController::class, 'today'])->name('today');
        Route::get('/students/today', [AttendanceController::class, 'studentsToday'])->name('students.today');
        Route::get('/monthly', [AttendanceController::class, 'monthly'])->name('monthly');
        Route::get('/payroll-export', [AttendanceController::class, 'payrollExport'])->name('payroll-export');
        Route::get('/staff/{user}/period', [AttendanceController::class, 'staffPeriod'])->name('staff.period');
        Route::get('/staff', [AttendanceController::class, 'staffReport'])->name('staff');
        Route::post('/staff/{user}/manual', [AttendanceController::class, 'updateManualStaffAttendance'])->name('staff.manual');
        Route::get('/people', [AttendanceController::class, 'people'])->name('people');
        Route::put('/people/bulk-student-ids', [AttendanceController::class, 'bulkUpdateStudentEnrollIds'])->name('people.bulk-student-ids');
        Route::put('/people/{user}', [AttendanceController::class, 'updatePerson'])->name('people.update');
        Route::get('/non-teaching-staff/create', [AttendanceController::class, 'createNonTeachingStaff'])->name('non-teaching-staff.create');
        Route::post('/non-teaching-staff', [AttendanceController::class, 'storeNonTeachingStaff'])->name('non-teaching-staff.store');
    });

    Route::prefix('parent')->name('parent.')->middleware('role:parent')->group(function () {
        Route::get('/dashboard', [ParentPortalController::class, 'dashboard'])->name('dashboard');
        
        // Parent attendance view
        Route::get('/attendance', [ParentPortalController::class, 'attendance'])->name('attendance');
        Route::get('/report-cards/{reportCard}', [ParentPortalController::class, 'previewReportCard'])->name('report-cards.preview');
        Route::get('/report-cards/{reportCard}/download', [ParentPortalController::class, 'downloadReportCard'])->name('report-cards.download');
        Route::get('/developmental-reports/{developmentalReport}', [ParentPortalController::class, 'previewDevelopmentalReport'])->name('developmental-reports.preview');
        Route::get('/developmental-reports/{developmentalReport}/download', [ParentPortalController::class, 'downloadDevelopmentalReport'])->name('developmental-reports.download');
        Route::get('/messages', [MessageController::class, 'parentIndex'])->name('messages.index');
        Route::post('/messages', [MessageController::class, 'parentStore'])->name('messages.store');
    });

    // Student routes
    Route::prefix('applicant')->name('applicant.')->middleware('role:applicant')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\ApplicantCbtController::class, 'dashboard'])->name('dashboard');
        Route::get('/exam/start', [App\Http\Controllers\ApplicantCbtController::class, 'start'])->name('start-exam');
        Route::get('/attempt/{attempt}', [App\Http\Controllers\ApplicantCbtController::class, 'take'])->name('take-exam');
        Route::post('/attempt/{attempt}/save', [App\Http\Controllers\ApplicantCbtController::class, 'save'])->name('save-answer');
        Route::post('/attempt/{attempt}/submit', [App\Http\Controllers\ApplicantCbtController::class, 'submit'])->name('submit-exam');
    });

    // Student routes
    Route::prefix('student')->name('student.')->middleware('role:student')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
        Route::get('/assignments', [StudentController::class, 'assignments'])->name('assignments.index');
        Route::get('/exams', [StudentController::class, 'exams'])->name('exams.index');
        Route::get('/results', [StudentController::class, 'results'])->name('results.index');
        Route::get('/reports', [StudentController::class, 'reports'])->name('reports.index');
        Route::get('/developmental-reports', [StudentController::class, 'developmentalReports'])->name('developmental-reports.index');
        Route::get('/developmental-reports/{developmentalReport}', [StudentController::class, 'previewDevelopmentalReport'])->name('developmental-reports.preview');
        Route::get('/developmental-reports/{developmentalReport}/download', [StudentController::class, 'downloadDevelopmentalReport'])->name('developmental-reports.download');
        Route::get('/learning-sessions', [StudentLearningSessionController::class, 'index'])->name('learning.index');
        Route::get('/learning-sessions/{learningSession}', [StudentLearningSessionController::class, 'show'])->name('learning.show');
        Route::post('/learning-sessions/{learningSession}/submit', [StudentLearningSessionController::class, 'submit'])->name('learning.submit');
        Route::post('/learning-sessions/{learningSession}/feedback', [StudentLearningSessionController::class, 'feedback'])->name('learning.feedback');
        Route::post('/learning-sessions/{learningSession}/comments', [StudentLearningSessionController::class, 'comment'])->name('learning.comments.store');
        Route::get('/learning-attempts/{attempt}/result', [StudentLearningSessionController::class, 'result'])->name('learning.result');
        Route::get('/report-cards/{reportCard}', [StudentController::class, 'viewReportCard'])->name('report-cards.preview');
        Route::get('/report-cards/{reportCard}/download', [StudentController::class, 'downloadReportCard'])->name('report-cards.download');
        Route::get('/exam/{exam}/start', [StudentController::class, 'startExam'])->name('start-exam');
        Route::get('/attempt/{attempt}', [StudentController::class, 'takeExam'])->name('take-exam');
        Route::post('/attempt/{attempt}/save', [StudentController::class, 'saveAnswer'])->name('save-answer');
        Route::post('/attempt/{attempt}/submit', [StudentController::class, 'submitExam'])->name('submit-exam');
        Route::get('/attempt/{attempt}/result', [StudentController::class, 'viewResult'])->name('view-result');
        Route::get('/attempt/{attempt}/download-pdf', [StudentController::class, 'downloadResultPDF'])->name('download-result-pdf');
        Route::get('/attempt/{attempt}/download-word', [StudentController::class, 'downloadResultWord'])->name('download-result-word');
    });


    // Teacher Score Entry
    Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
        Route::get('/assessment-studio', function () {
            return view('teacher.assessment-studio');
        })->name('assessment-studio');

        Route::get('/scores', [TeacherScoreController::class, 'dashboard'])->name('scores.dashboard');
        Route::get('/scores/select', [TeacherScoreController::class, 'selectClassSubject'])->name('scores.select');
        Route::get('/scores/enter', [TeacherScoreController::class, 'enterScores'])->name('scores.enter');
        Route::post('/scores/save', [TeacherScoreController::class, 'saveScores'])->name('scores.save');
        Route::post('/scores/submit', [TeacherScoreController::class, 'submitScores'])->name('scores.submit');
        Route::get('/scores/my-scores', [TeacherScoreController::class, 'myScores'])->name('scores.my-scores');
        Route::get('/scores/class-rankings', [TeacherScoreController::class, 'classRankings'])->name('scores.class-rankings');
        Route::get('/scores/class-rankings/export', [TeacherScoreController::class, 'classRankingsExport'])->name('scores.class-rankings.export');
    });

    Route::prefix('teacher/blog')->name('teacher.blog.')->middleware('role:teacher')->group(function () {
        Route::get('/', [BlogPostController::class, 'teacherIndex'])->name('index');
        Route::get('/create', [BlogPostController::class, 'teacherCreate'])->name('create');
        Route::post('/', [BlogPostController::class, 'teacherStore'])->name('store');
        Route::get('/{post}/edit', [BlogPostController::class, 'teacherEdit'])->name('edit');
        Route::put('/{post}', [BlogPostController::class, 'teacherUpdate'])->name('update');
    });

    // Nigerian Report Cards
    Route::middleware('role:admin,teacher')->group(function () {
        Route::get('/admin/report-cards', [NigerianReportCardController::class, 'index'])->name('admin.report-cards');
        Route::get('/admin/report-card-reviews', [NigerianReportCardController::class, 'reviews'])->name('admin.report-cards.reviews');
        Route::post('/admin/report-card-reviews/bulk-class-label', [NigerianReportCardController::class, 'bulkUpdateClassNameSnapshot'])->name('admin.report-cards.bulk-class-label');
        Route::get('/admin/report-cards/class-score-entry', [NigerianReportCardController::class, 'earlyPrimaryLearners'])->name('admin.report-cards.class-score-entry');
        Route::get('/admin/report-cards/manual', [NigerianReportCardController::class, 'manual'])->name('admin.report-cards.manual');
        Route::post('/admin/report-cards/manual', [NigerianReportCardController::class, 'storeManual'])->name('admin.report-cards.manual.store');
        Route::get('/admin/report-cards/historical-grants/{grant}/edit', [NigerianReportCardController::class, 'editGrantedHistoricalReport'])->name('admin.report-cards.historical-grants.edit');
        Route::post('/admin/report-cards/historical-grants', [NigerianReportCardController::class, 'grantHistoricalReportAccess'])->name('admin.report-cards.historical-grants.store');
        Route::delete('/admin/report-cards/historical-grants/{grant}', [NigerianReportCardController::class, 'revokeHistoricalReportAccess'])->name('admin.report-cards.historical-grants.revoke');
        Route::get('/admin/report-cards/generate/{student}', [NigerianReportCardController::class, 'generate'])->name('admin.report-cards.generate');
        Route::get('/admin/report-cards/{id}/preview', [NigerianReportCardController::class, 'preview'])->name('admin.report-cards.preview');
        Route::get('/admin/report-cards/{id}/visual-preview', [NigerianReportCardController::class, 'visualPreview'])->name('admin.report-cards.visual-preview');
        Route::get('/admin/report-cards/{id}/download', [NigerianReportCardController::class, 'downloadPDF'])->name('admin.report-cards.download');
        Route::post('/admin/report-cards/bulk', [NigerianReportCardController::class, 'bulkGenerate'])->name('admin.report-cards.bulk');
        Route::put('/admin/report-cards/{id}', [NigerianReportCardController::class, 'update'])->name('admin.report-cards.update');
        Route::put('/admin/report-cards/{id}/scores', [NigerianReportCardController::class, 'updateScores'])->name('admin.report-cards.scores');
        Route::put('/admin/report-cards/{id}/submit-review', [NigerianReportCardController::class, 'submitForReview'])->name('admin.report-cards.submit-review');
        Route::put('/admin/report-cards/bulk/approve-review', [NigerianReportCardController::class, 'bulkApproveAcademicReview'])->name('admin.report-cards.bulk-approve-review');
        Route::post('/admin/report-cards/bulk/export', [NigerianReportCardController::class, 'bulkExportAcademicReview'])->name('admin.report-cards.bulk-export');
        Route::put('/admin/report-cards/bulk/publish', [NigerianReportCardController::class, 'bulkPublish'])->name('admin.report-cards.bulk-publish');
        Route::put('/admin/report-cards/{id}/approve-review', [NigerianReportCardController::class, 'approveAcademicReview'])->name('admin.report-cards.approve-review');
        Route::put('/admin/report-cards/{id}/reject-review', [NigerianReportCardController::class, 'rejectAcademicReview'])->name('admin.report-cards.reject-review');
        Route::put('/admin/report-cards/{id}/publication', [NigerianReportCardController::class, 'updatePublication'])->name('admin.report-cards.publication');

        Route::get('/admin/developmental-reports', [DevelopmentalReportController::class, 'index'])->name('admin.developmental-reports.index');
        Route::get('/admin/developmental-reports/student/{student}/edit', [DevelopmentalReportController::class, 'edit'])->name('admin.developmental-reports.edit');
        Route::put('/admin/developmental-reports/{developmentalReport}', [DevelopmentalReportController::class, 'update'])->name('admin.developmental-reports.update');
        Route::get('/admin/developmental-reports/{developmentalReport}', [DevelopmentalReportController::class, 'show'])->name('admin.developmental-reports.show');
        Route::put('/admin/developmental-reports/bulk/publish', [DevelopmentalReportController::class, 'bulkPublish'])->name('admin.developmental-reports.bulk-publish');
        Route::get('/admin/developmental-reports/{developmentalReport}/download', [DevelopmentalReportController::class, 'download'])->name('admin.developmental-reports.download');
        Route::put('/admin/developmental-reports/{developmentalReport}/publish', [DevelopmentalReportController::class, 'publish'])->name('admin.developmental-reports.publish');
        Route::put('/admin/developmental-reports/{developmentalReport}/unpublish', [DevelopmentalReportController::class, 'unpublish'])->name('admin.developmental-reports.unpublish');
    });



    Route::prefix('admin/blog')->name('admin.blog.')->middleware('blog.studio')->group(function () {
        Route::get('/', [BlogPostController::class, 'adminIndex'])->name('index');
        Route::get('/create', [BlogPostController::class, 'adminCreate'])->name('create');
        Route::post('/', [BlogPostController::class, 'adminStore'])->name('store');
        Route::get('/{post}/edit', [BlogPostController::class, 'adminEdit'])->name('edit');
        Route::put('/{post}', [BlogPostController::class, 'adminUpdate'])->name('update');
        Route::delete('/{post}', [BlogPostController::class, 'adminDestroy'])->name('destroy');
    });

    Route::prefix('admin')->name('admin.')->middleware('blog.studio')->group(function () {
        Route::get('/homepage-notice', [HomepageNoticeController::class, 'edit'])->name('homepage-notice.edit');
        Route::put('/homepage-notice', [HomepageNoticeController::class, 'update'])->name('homepage-notice.update');
        Route::put('/gallery-access', [GalleryAccessController::class, 'update'])
            ->middleware('role:admin')
            ->name('gallery-access.update');

        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    Route::prefix('admin')->name('admin.')->middleware('gallery.studio')->group(function () {
        Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
        Route::get('/gallery/create', [GalleryController::class, 'create'])->name('gallery.create');
        Route::post('/gallery', [GalleryController::class, 'store'])->name('gallery.store');
        Route::get('/gallery/{album}/edit', [GalleryController::class, 'edit'])->name('gallery.edit');
        Route::put('/gallery/{album}', [GalleryController::class, 'update'])->name('gallery.update');
        Route::delete('/gallery/{album}', [GalleryController::class, 'destroy'])->name('gallery.destroy');
    });

        // Admin/Teacher routes
        Route::prefix('admin')->name('admin.')->middleware('role:admin,teacher')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
            Route::get('/my-learners', [FormTeacherController::class, 'myLearners'])->name('form-teacher.learners');
            Route::patch('/my-learners/{student}/name', [FormTeacherController::class, 'updateLearnerName'])->name('form-teacher.learners.update-name');
            Route::get('/teaching-learners', [TeacherLearnerController::class, 'index'])->name('teaching-learners.index');
            Route::get('/my-subjects', [SubjectController::class, 'mySubjects'])->name('subjects.my');
            Route::post('/my-subjects/reject', [SubjectController::class, 'requestRejection'])->name('subjects.reject-request');
            Route::get('/messages', [MessageController::class, 'adminIndex'])->name('messages.index');
            Route::post('/messages', [MessageController::class, 'adminStore'])->name('messages.store');
            
            // Admin-only routes
            Route::middleware('role:admin')->group(function () {
                Route::get('/bulk-sms', [AdminBulkSmsController::class, 'index'])->name('bulk-sms.index');
                Route::post('/bulk-sms', [AdminBulkSmsController::class, 'store'])->middleware('throttle:3,1')->name('bulk-sms.store');
                Route::post('/bulk-sms/{campaign}/retry-failed', [AdminBulkSmsController::class, 'retryFailed'])->middleware('throttle:3,1')->name('bulk-sms.retry-failed');
                Route::post('/bulk-sms/{campaign}/continue', [AdminBulkSmsController::class, 'continueQueued'])->middleware('throttle:6,1')->name('bulk-sms.continue');
                Route::get('/school-visits', [AdminSchoolVisitRequestController::class, 'index'])->name('school-visits.index');
                Route::put('/school-visits/{schoolVisitRequest}', [AdminSchoolVisitRequestController::class, 'update'])->name('school-visits.update');
                Route::post('/birthday-greetings/{student}', [BirthdayGreetingController::class, 'store'])
                    ->name('birthday-greetings.store');
                Route::post('/birthday-greetings/{birthdayGreeting}/retry-sms', [BirthdayGreetingController::class, 'retrySms'])
                    ->name('birthday-greetings.retry-sms');
                Route::get('/birthday-greetings/{birthdayGreeting}', [BirthdayGreetingController::class, 'show'])
                    ->name('birthday-greetings.show');

                // Academic Sessions & Terms Management
                Route::get('/academic-sessions', [AdminController::class, 'academicSessions'])->name('academic-sessions.index');
                Route::post('/academic-sessions', [AdminController::class, 'storeAcademicSession'])->name('academic-sessions.store');
                Route::put('/academic-sessions/{session}/activate', [AdminController::class, 'activateAcademicSession'])->name('academic-sessions.activate');
                Route::delete('/academic-sessions/{session}', [AdminController::class, 'deleteAcademicSession'])->name('academic-sessions.delete');
                
                Route::post('/terms', [AdminController::class, 'storeTerm'])->name('terms.store');
                Route::get('/terms/{term}/edit', [AdminController::class, 'editTerm'])->name('terms.edit');
                Route::put('/terms/{term}', [AdminController::class, 'updateTerm'])->name('terms.update');
                Route::put('/terms/{term}/activate', [AdminController::class, 'activateTerm'])->name('terms.activate');
                Route::delete('/terms/{term}', [AdminController::class, 'deleteTerm'])->name('terms.delete');
                
                // Teacher Management
                Route::get('/teachers', [AdminController::class, 'teachers'])->name('teachers');
                Route::get('/teachers/create', [AdminController::class, 'createTeacher'])->name('teacher.create');
                Route::post('/teachers', [AdminController::class, 'storeTeacher'])->name('teacher.store');
                Route::get('/teachers/{teacher}/edit', [AdminController::class, 'editTeacher'])->name('teacher.edit');
                Route::put('/teachers/{teacher}', [AdminController::class, 'updateTeacher'])->name('teacher.update');
                Route::delete('/teachers/{teacher}', [AdminController::class, 'deleteTeacher'])->name('teacher.delete');
                Route::get('/teachers/{teacher}/classes', [AdminController::class, 'assignTeacherClasses'])->name('teacher.assign-classes');
                Route::put('/teachers/{teacher}/classes', [AdminController::class, 'updateTeacherClasses'])->name('teacher.update-classes');
                
                // Student Management
                Route::get('/students', [AdminController::class, 'students'])->name('students');
                Route::get('/students/create', [AdminController::class, 'createStudent'])->name('student.create');
                Route::post('/students', [AdminController::class, 'storeStudent'])->name('student.store');
                Route::get('/students/{student}/edit', [AdminController::class, 'editStudent'])->name('student.edit');
                Route::put('/students/{student}', [AdminController::class, 'updateStudent'])->name('student.update');
                Route::delete('/students/{student}', [AdminController::class, 'deleteStudent'])->name('student.delete');
                
                // Class Management
                Route::get('/classes', [AdminController::class, 'classes'])->name('classes');
                Route::post('/classes', [AdminController::class, 'storeClass'])->name('class.store');
                Route::get('/classes/{class}/edit', [AdminController::class, 'editClass'])->name('class.edit');
                Route::put('/classes/{class}', [AdminController::class, 'updateClass'])->name('class.update');
                Route::delete('/classes/{class}', [AdminController::class, 'deleteClass'])->name('class.delete');
                
                // Subjects Management
                Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
                Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
                Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
                Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
                Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
                Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
                Route::get('/subjects/{subject}/teachers', [SubjectController::class, 'assignTeachers'])->name('subjects.assign-teachers');
                Route::put('/subjects/{subject}/teachers', [SubjectController::class, 'updateTeachers'])->name('subjects.update-teachers');
                Route::get('/teachers/{teacher}/subjects', [SubjectController::class, 'assignSubjects'])->name('subjects.assign-subjects');
                Route::put('/teachers/{teacher}/subjects', [SubjectController::class, 'updateSubjects'])->name('subjects.update-subjects');
                Route::put('/subjects/rejection-requests/{requestId}/approve', [SubjectController::class, 'approveRejectionRequest'])->name('subjects.rejection-requests.approve');
                
                // Form Teacher Management
                Route::get('/form-teachers', [FormTeacherController::class, 'index'])->name('form-teachers.index');
                Route::get('/form-teachers/create', [FormTeacherController::class, 'create'])->name('form-teachers.create');
                Route::post('/form-teachers', [FormTeacherController::class, 'store'])->name('form-teachers.store');
                Route::get('/form-teachers/{formTeacher}', [FormTeacherController::class, 'show'])->name('form-teachers.show');
                Route::get('/form-teachers/{formTeacher}/edit', [FormTeacherController::class, 'edit'])->name('form-teachers.edit');
                Route::put('/form-teachers/{formTeacher}', [FormTeacherController::class, 'update'])->name('form-teachers.update');
                Route::delete('/form-teachers/{formTeacher}', [FormTeacherController::class, 'destroy'])->name('form-teachers.destroy');

            Route::get('/enquiries', [AdminAdmissionEnquiryController::class, 'index'])->name('enquiries.index');
            Route::get('/enquiries/offline/create', [AdminAdmissionEnquiryController::class, 'createOffline'])->name('enquiries.offline.create');
            Route::post('/enquiries/offline', [AdminAdmissionEnquiryController::class, 'storeOffline'])->name('enquiries.offline.store');
            Route::get('/enquiries/{enquiry}', [AdminAdmissionEnquiryController::class, 'show'])->name('enquiries.show');
            Route::put('/enquiries/{enquiry}', [AdminAdmissionEnquiryController::class, 'update'])->name('enquiries.update');
            Route::post('/enquiries/{enquiry}/applicant-access', [AdminAdmissionEnquiryController::class, 'issueApplicantAccess'])->name('enquiries.applicant-access');
            Route::post('/enquiries/{enquiry}/enroll', [AdminAdmissionEnquiryController::class, 'enroll'])->name('enquiries.enroll');
            Route::get('/parent-feedback', [AdminParentFeedbackController::class, 'index'])->name('parent-feedback.index');
            Route::get('/parent-feedback/{parentFeedback}', [AdminParentFeedbackController::class, 'show'])->name('parent-feedback.show');
            Route::put('/parent-feedback/{parentFeedback}', [AdminParentFeedbackController::class, 'update'])->name('parent-feedback.update');
            Route::get('/admission-form-payments', [AdminAdmissionFormPaymentController::class, 'index'])->name('admission-form-payments.index');
            Route::get('/admission-form-payments/{payment}', [AdminAdmissionFormPaymentController::class, 'show'])->name('admission-form-payments.show');
            Route::put('/admission-form-payments/{payment}', [AdminAdmissionFormPaymentController::class, 'update'])->name('admission-form-payments.update');

            Route::get('/blog-managers', [AdminController::class, 'blogManagers'])->name('blog-managers.index');
            Route::get('/blog-managers/create', [AdminController::class, 'createBlogManager'])->name('blog-managers.create');
            Route::post('/blog-managers', [AdminController::class, 'storeBlogManager'])->name('blog-managers.store');
            Route::put('/blog-managers/{manager}/revoke', [AdminController::class, 'revokeBlogManager'])->name('blog-managers.revoke');
            Route::delete('/blog-managers/{manager}', [AdminController::class, 'deleteBlogManager'])->name('blog-managers.destroy');

            Route::get('/parents', [AdminParentController::class, 'index'])->name('parents.index');
            Route::post('/parents', [AdminParentController::class, 'store'])->name('parents.store');
            Route::post('/parents/{parent}/children', [AdminParentController::class, 'attachStudent'])->name('parents.children.attach');
            Route::delete('/parents/{parent}/children/{student}', [AdminParentController::class, 'detachStudent'])->name('parents.children.detach');

            Route::get('/fee-clearances', [AdminFeeClearanceController::class, 'index'])->name('fee-clearances.index');
            Route::put('/fee-clearances/{student}', [AdminFeeClearanceController::class, 'update'])->name('fee-clearances.update');
            Route::post('/fee-clearances/{student}/payments', [AdminFeeClearanceController::class, 'storePayment'])->name('fee-clearances.payments.store');
            Route::put('/fee-schedules', [AdminFeeClearanceController::class, 'saveSchedule'])->name('fee-schedules.update');
        });

        // Exams (accessible by admin and teachers)
        Route::get('/exams', [AdminController::class, 'exams'])->name('exams');
        Route::get('/exams/create', [AdminController::class, 'createExam'])->name('exam.create');
        Route::post('/exams', [AdminController::class, 'storeExam'])->name('exam.store');
        Route::get('/exams/{exam}/edit', [AdminController::class, 'editExam'])->name('exam.edit');
        Route::put('/exams/{exam}', [AdminController::class, 'updateExam'])->name('exam.update');
        Route::delete('/exams/{exam}', [AdminController::class, 'deleteExam'])->name('exam.delete');
        Route::get('/exams/{exam}/manual-scores', [AdminController::class, 'manualExamScores'])->name('exam.manual-scores');
        Route::post('/exams/{exam}/manual-scores', [AdminController::class, 'storeManualExamScores'])->name('exam.manual-scores.store');
        Route::get('/exams/{exam}/questions', [AdminController::class, 'examQuestions'])->name('exam.questions');
        Route::post('/exams/{exam}/questions', [AdminController::class, 'storeQuestion'])->name('exam.question.store');
        Route::post('/exams/{exam}/questions/bulk-import', [AdminController::class, 'bulkImportObjectiveQuestions'])->name('exam.questions.bulk-import');
        Route::post('/exams/{exam}/questions/read-document', [AdminController::class, 'readObjectiveQuestionsDocument'])->name('exam.questions.read-document');
        Route::post('/exams/{exam}/passages', [AdminController::class, 'storeQuestionPassage'])->name('exam.passage.store');
        Route::put('/passages/{passage}', [AdminController::class, 'updateQuestionPassage'])->name('exam.passage.update');
        Route::delete('/passages/{passage}', [AdminController::class, 'deleteQuestionPassage'])->name('exam.passage.delete');
        Route::get('/questions/{question}/edit', [AdminController::class, 'editQuestion'])->name('question.edit');
        Route::put('/questions/{question}', [AdminController::class, 'updateQuestion'])->name('question.update');
        Route::delete('/questions/{question}', [AdminController::class, 'deleteQuestion'])->name('question.delete');

        // Learning Sessions
        Route::get('/classroom-oversight', [LearningSessionController::class, 'oversight'])->name('classroom-oversight');
        Route::get('/classroom-activities', [LearningSessionController::class, 'assessmentActivities'])->name('classroom-activities');
        Route::get('/learning-sessions', [LearningSessionController::class, 'index'])->name('learning-sessions.index');
        Route::get('/learning-sessions/create-topic', [LearningSessionController::class, 'createTopic'])->name('learning-sessions.create-topic');
        Route::post('/learning-sessions/create-topic', [LearningSessionController::class, 'storeTopic'])->name('learning-sessions.store-topic');
        Route::get('/learning-sessions/create', [LearningSessionController::class, 'create'])->name('learning-sessions.create');
        Route::post('/learning-sessions', [LearningSessionController::class, 'store'])->name('learning-sessions.store');
        Route::get('/learning-sessions/{learningSession}/edit', [LearningSessionController::class, 'edit'])->name('learning-sessions.edit');
        Route::get('/learning-sessions/{learningSession}/submissions', [LearningSessionController::class, 'submissions'])->name('learning-sessions.submissions');
        Route::post('/learning-sessions/{learningSession}/publish', [LearningSessionController::class, 'publish'])->name('learning-sessions.publish');
        Route::get('/learning-attempts/{attempt}/grade', [LearningSessionController::class, 'gradeAttempt'])->name('learning-sessions.attempts.grade');
        Route::put('/learning-attempts/{attempt}/grade', [LearningSessionController::class, 'updateAttempt'])->name('learning-sessions.attempts.update');
        Route::put('/learning-sessions/{learningSession}', [LearningSessionController::class, 'update'])->name('learning-sessions.update');
        Route::delete('/learning-sessions/{learningSession}', [LearningSessionController::class, 'destroy'])->name('learning-sessions.destroy');
        Route::post('/learning-sessions/{learningSession}/attachments', [LearningSessionController::class, 'uploadAttachment'])->name('learning-sessions.attachments.store');
        Route::post('/learning-sessions/{learningSession}/comments', [LearningSessionController::class, 'comment'])->name('learning-sessions.comments.store');
        Route::post('/learning-sessions/{learningSession}/questions', [LearningSessionController::class, 'storeQuestion'])->name('learning-sessions.questions.store');
        Route::put('/learning-questions/{question}', [LearningSessionController::class, 'updateQuestion'])->name('learning-sessions.questions.update');
        Route::delete('/learning-questions/{question}', [LearningSessionController::class, 'destroyQuestion'])->name('learning-sessions.questions.destroy');
        Route::post('/learning-comments/{comment}/moderate', [LearningSessionController::class, 'moderateComment'])->name('learning-comments.moderate');
        
        // Results & Grading
        Route::get('/exams/{exam}/results', [AdminController::class, 'examResults'])->name('exam.results');
        Route::put('/exams/{exam}/result-release', [AdminController::class, 'updateResultRelease'])->name('exam.result-release');
        Route::get('/attempts/class/{class}', [AdminController::class, 'classAttempts'])->name('attempts.class');
        Route::get('/attempts/{attempt}/grade', [AdminController::class, 'gradeAttempt'])->name('attempt.grade');
        Route::post('/attempts/{attempt}/grade', [AdminController::class, 'updateGrading'])->name('attempt.update-grade');
        Route::post('/attempts/{attempt}/reject', [AdminController::class, 'rejectAttempt'])->name('attempt.reject');
        
        // Exports
        Route::get('/exams/{exam}/export/pdf', [AdminController::class, 'exportResultsPDF'])->name('exam.export.pdf');
        Route::get('/exams/{exam}/export/word', [AdminController::class, 'exportResultsWord'])->name('exam.export.word');
        Route::get('/attempts/{attempt}/print', [AdminController::class, 'printScript'])->name('attempt.print');
        
        // Results Portal Routes
        Route::prefix('results')->name('results.')->withoutMiddleware('verified')->group(function () {
            Route::get('/', [ResultsController::class, 'index'])->name('index');
            Route::get('/statistics', [ResultsController::class, 'statistics'])->name('statistics');
            Route::get('/exam/{exam}', [ResultsController::class, 'examWise'])->name('exam-wise');
            Route::get('/class/{class}', [ResultsController::class, 'classWise'])->name('class-wise');
            Route::get('/student/{student}', [ResultsController::class, 'studentResults'])->name('student');
            Route::get('/export/pdf', [ResultsController::class, 'exportPDF'])->name('export-pdf');
            Route::get('/export/csv', [ResultsController::class, 'exportCSV'])->name('export-csv');
        });
    });

    // Form Teacher routes (for teachers) - FormTeacherController was renamed to TeacherScoreController
    // These routes are commented out because the methods don't exist in TeacherScoreController
    // TODO: Implement these methods or create a new FormTeacherController
    // Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
    //     Route::get('/form-teacher/dashboard', [FormTeacherController::class, 'dashboard'])->name('form-teacher.dashboard');
    //     Route::get('/form-teacher/class/{class}/results', [FormTeacherController::class, 'classResults'])->name('form-teacher.class-results');
    //     Route::get('/form-teacher/class/{class}/export', [FormTeacherController::class, 'exportResults'])->name('form-teacher.export-results');
    //     
    //     // Form Teacher - Add Students
    //     Route::get('/form-teacher/class/{class}/students/add', [FormTeacherController::class, 'showAddStudents'])->name('form-teacher.add-students');
    //     Route::post('/form-teacher/class/{class}/students', [FormTeacherController::class, 'storeStudentInClass'])->name('form-teacher.store-student');
    //     Route::delete('/form-teacher/class/{class}/students/{student}', [FormTeacherController::class, 'removeStudentFromClass'])->name('form-teacher.remove-student');
    //     
    //     // Form Teacher - Compile Results
    //     Route::get('/form-teacher/class/{class}/compile-results', [FormTeacherController::class, 'compileResults'])->name('form-teacher.compile-results');
    //     Route::get('/form-teacher/class/{class}/compile-results/form', [FormTeacherController::class, 'showCompileForm'])->name('form-teacher.compile-form');
    //     Route::post('/form-teacher/class/{class}/compile-results', [FormTeacherController::class, 'storeCompiledResults'])->name('form-teacher.store-compiled-results');
    //     
    //     // Form Teacher - Report Cards
    //     Route::get('/report-cards', [FormTeacherController::class, 'reportCards'])->name('report-cards');
    //     Route::get('/report-cards/create', [FormTeacherController::class, 'showReportCardForm'])->name('report-card.create');
    //     Route::get('/report-cards/student/{student}', [FormTeacherController::class, 'showReportCardForm'])->name('report-card.edit');
    //     Route::post('/report-cards', [FormTeacherController::class, 'storeReportCard'])->name('report-card.store');
    //     Route::get('/report-cards/{reportCard}/pdf', [FormTeacherController::class, 'generateReportCardPDF'])->name('report-card.pdf');
    //     Route::delete('/report-cards/{reportCard}', [FormTeacherController::class, 'deleteReportCard'])->name('report-card.delete');
    // });
});

// Temporary route to fix exam total marks
Route::get('/fix-exam-totals', function() {
    $exams = \App\Models\Exam::all();
    $fixed = 0;
    $report = '<h1>Exam Totals Fix Report</h1><table border="1" style="border-collapse:collapse; padding:10px;"><tr><th>Exam</th><th>Old Total</th><th>New Total</th><th>Status</th></tr>';
    
    foreach ($exams as $exam) {
        $oldTotal = $exam->total_marks;
        $correctTotal = $exam->questions()->sum('marks');
        
        if ($oldTotal != $correctTotal) {
            $exam->update(['total_marks' => $correctTotal]);
            $report .= "<tr><td>{$exam->title}</td><td style='color:red'>{$oldTotal}</td><td style='color:green'>{$correctTotal}</td><td>✅ Fixed</td></tr>";
            $fixed++;
        } else {
            $report .= "<tr><td>{$exam->title}</td><td>{$oldTotal}</td><td>{$correctTotal}</td><td>✓ Already correct</td></tr>";
        }
    }
    
    $report .= '</table><br><h2 style="color:green">✅ Fixed ' . $fixed . ' exam(s)!</h2>';
    $report .= '<br><a href="/">Go to Homepage</a>';
    
    return $report;
});

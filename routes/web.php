<?php

use App\Http\Controllers\Admin\AcademicLevelController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\LiveClassController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudyMaterialController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\CurriculumController as AdminCurriculumController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\Admin\EnrolmentController as AdminEnrolmentController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EnquiryController as PublicEnquiryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\Student\CheckoutController as StudentCheckoutController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\OrderController as StudentOrderController;
use App\Http\Controllers\Student\EnrolmentController as StudentEnrolmentController;
use App\Http\Controllers\Student\LiveClassController as StudentLiveClassController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Teacher\CourseController as TeacherCourseController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\EarningsController as TeacherEarningsController;
use App\Http\Controllers\Teacher\LiveClassController as TeacherLiveClassController;
use App\Http\Controllers\Teacher\MaterialController as TeacherMaterialController;
use App\Http\Controllers\Teacher\ProfileController as TeacherProfileController;
use App\Http\Controllers\Teacher\StudentController as TeacherStudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Aarem — public website routes (database-driven)
|--------------------------------------------------------------------------
| All public content comes from the database, managed in the custom Blade
| admin below (/admin/*). Structure (pivot 2026-12-13): Class 8-12 + Bachelor/Master
| degree levels, programs (BBA/BBM/BIM/BBS/MBA/MBS) and semesters.
| Student accounts + enrolment Batch 4; Nepal payments Batch 5; LMS Batch 6; live classes Batch 7; teacher dashboard Batch 8.
*/

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/courses', [PageController::class, 'courses'])->name('courses.index');
Route::get('/courses/{slug}', [PageController::class, 'course'])->name('courses.show');

Route::get('/levels/{level}', [PageController::class, 'level'])->name('levels.show');

Route::get('/programs/{program}', [PageController::class, 'program'])->name('programs.show');

// Pre-pivot school URLs: 301 to the closest Class 8-12 + Bachelor/Master equivalent
// (or the course catalogue) so old links never dead-end.
Route::get('/classes/{level}', [PageController::class, 'legacyLevel']);
Route::get('/streams/{stream}', [PageController::class, 'legacyStream']);

Route::get('/teachers', [PageController::class, 'teachers'])->name('teachers.index');
Route::get('/teachers/{slug}', [PageController::class, 'teacher'])->name('teachers.show');

Route::get('/study-materials', [PageController::class, 'materials'])->name('materials');
Route::get('/study-materials/{slug}/download', [PageController::class, 'materialDownload'])->name('materials.download');
Route::get('/blog', [PageController::class, 'blog'])->name('blog.index');
Route::get('/blog/{slug}', [PageController::class, 'article'])->name('blog.show');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');

/*
|--------------------------------------------------------------------------
| Aarem — student accounts + enrolment (Batch 4)
|--------------------------------------------------------------------------
| Registration/login, password reset, email verification (implemented
| but not enforced until real SMTP is configured), student dashboard,
| profile and enrolment requests. Batch 5 adds checkout (eSewa/Khalti/
| manual) for priced courses; unpriced courses keep the WhatsApp path.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:10,1')->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')->name('password.update');
});

Route::middleware(['auth', 'student'])->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    // Batch 7 — live-class timetable, checked join redirect, recordings.
    Route::get('/live-classes', [StudentLiveClassController::class, 'index'])->name('live-classes.index');
    Route::post('/live-classes/{liveClass}/join', [StudentLiveClassController::class, 'join'])
        ->middleware('throttle:30,1')->name('live-classes.join');
    Route::get('/live-classes/{liveClass}/recording', [StudentLiveClassController::class, 'recording'])->name('live-classes.recording');
    Route::get('/my-courses', [StudentDashboardController::class, 'myCourses'])->name('my-courses');
    Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [StudentProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1')->name('profile.password');
    Route::get('/courses/{course}/enrol', [StudentEnrolmentController::class, 'create'])->name('enrol.create');
    Route::post('/courses/{course}/enrol', [StudentEnrolmentController::class, 'store'])
        ->middleware('throttle:10,1')->name('enrol.store');
    Route::patch('/enrolments/{enrolment}/cancel', [StudentEnrolmentController::class, 'cancel'])->name('enrolments.cancel');

    // Batch 5 — checkout, orders/invoices, manual receipts.
    Route::get('/courses/{course}/checkout', [StudentCheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/courses/{course}/checkout', [StudentCheckoutController::class, 'store'])
        ->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/orders', [StudentOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/receipt', [StudentOrderController::class, 'uploadReceipt'])
        ->middleware('throttle:10,1')->name('orders.receipt.upload');
});

// Order detail/invoice/receipt: owning student or admin (checked in
// the controller), so these sit under plain auth, not student-only.
Route::middleware('auth')->group(function () {
    Route::get('/orders/{order}', [StudentOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/invoice', [StudentOrderController::class, 'invoice'])->name('orders.invoice');
    Route::get('/orders/{order}/receipt', [StudentOrderController::class, 'receipt'])->name('orders.receipt');
});

// Batch 5 — gateway return callbacks. GET redirects from eSewa/Khalti,
// so no CSRF token exists; safety is signature/status/lookup
// verification server-side + idempotent mark-paid (see controller).
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/payments/esewa/success', [PaymentCallbackController::class, 'esewaSuccess'])->name('payments.esewa.success');
    Route::get('/payments/esewa/failure/{orderNumber}', [PaymentCallbackController::class, 'esewaFailure'])->name('payments.esewa.failure');
    Route::get('/payments/khalti/return', [PaymentCallbackController::class, 'khaltiReturn'])->name('payments.khalti.return');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// Batch 6 — recorded lesson player. Preview lessons are public;
// others need an approved enrolment (enforced in the controller).
Route::get('/learn/{course:slug}/{lesson}', [LearnController::class, 'show'])->name('learn.show');
Route::get('/learn/{course:slug}/{lesson}/notes', [LearnController::class, 'notes'])->name('learn.notes');
Route::middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::post('/learn/{course:slug}/{lesson}/complete', [LearnController::class, 'complete'])->name('learn.complete');
    Route::post('/learn/{course:slug}/{lesson}/position', [LearnController::class, 'position'])->name('learn.position');
});


/*
|--------------------------------------------------------------------------
| Aarem — teacher dashboard (Batch 8)
|--------------------------------------------------------------------------
| Teachers (role=teacher, linked profile) manage only their own
| courses/curriculum/live classes/students/materials. Admins are sent
| to /admin; students get 403. Price/status/revenue-share stay admin.
*/
Route::middleware(['auth', 'teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', [TeacherDashboardController::class, 'index'])->name('dashboard');
    Route::get('/courses', [TeacherCourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}/edit', [TeacherCourseController::class, 'edit'])->name('courses.edit');
    Route::patch('/courses/{course}', [TeacherCourseController::class, 'update'])->name('courses.update');
    Route::get('/courses/{course}/curriculum', [TeacherCourseController::class, 'curriculum'])->name('courses.curriculum');
    Route::post('/courses/{course}/chapters', [TeacherCourseController::class, 'storeChapter'])->name('chapters.store');
    Route::patch('/chapters/{chapter}', [TeacherCourseController::class, 'updateChapter'])->name('chapters.update');
    Route::delete('/chapters/{chapter}', [TeacherCourseController::class, 'destroyChapter'])->name('chapters.destroy');
    Route::post('/chapters/{chapter}/lessons', [TeacherCourseController::class, 'storeLesson'])->name('lessons.store');
    Route::post('/chapters/{chapter}/bulk-lessons', [TeacherCourseController::class, 'bulkLessons'])->name('lessons.bulk');
    Route::patch('/lessons/{lesson}', [TeacherCourseController::class, 'updateLesson'])->name('lessons.update');
    Route::delete('/lessons/{lesson}', [TeacherCourseController::class, 'destroyLesson'])->name('lessons.destroy');
    Route::post('/curriculum/reorder/{type}/{id}', [TeacherCourseController::class, 'reorder'])
        ->whereIn('type', ['chapter', 'lesson'])->name('curriculum.reorder');

    Route::get('/live-classes', [TeacherLiveClassController::class, 'index'])->name('live-classes.index');
    Route::get('/live-classes/create', [TeacherLiveClassController::class, 'create'])->name('live-classes.create');
    Route::post('/live-classes', [TeacherLiveClassController::class, 'store'])->name('live-classes.store');
    Route::get('/live-classes/{liveClass}/edit', [TeacherLiveClassController::class, 'edit'])->name('live-classes.edit');
    Route::patch('/live-classes/{liveClass}', [TeacherLiveClassController::class, 'update'])->name('live-classes.update');
    Route::post('/live-classes/{liveClass}/cancel', [TeacherLiveClassController::class, 'cancel'])->name('live-classes.cancel');
    Route::post('/live-classes/{liveClass}/duplicate-weekly', [TeacherLiveClassController::class, 'duplicateWeekly'])->name('live-classes.duplicate-weekly');
    Route::get('/live-classes/{liveClass}/attendance', [TeacherLiveClassController::class, 'attendance'])->name('live-classes.attendance');
    Route::get('/live-classes/{liveClass}/attendance.csv', [TeacherLiveClassController::class, 'attendanceCsv'])->name('live-classes.attendance-csv');

    Route::get('/students', [TeacherStudentController::class, 'index'])->name('students.index');
    Route::get('/students/course/{course}', [TeacherStudentController::class, 'course'])->name('students.course');
    Route::patch('/enrolments/{enrolment}/review', [TeacherStudentController::class, 'review'])->name('enrolments.review');

    Route::get('/materials', [TeacherMaterialController::class, 'index'])->name('materials.index');
    Route::get('/materials/create', [TeacherMaterialController::class, 'create'])->name('materials.create');
    Route::post('/materials', [TeacherMaterialController::class, 'store'])->name('materials.store');
    Route::get('/materials/{material}/edit', [TeacherMaterialController::class, 'edit'])->name('materials.edit');
    Route::patch('/materials/{material}', [TeacherMaterialController::class, 'update'])->name('materials.update');
    Route::delete('/materials/{material}', [TeacherMaterialController::class, 'destroy'])->name('materials.destroy');

    Route::get('/earnings', [TeacherEarningsController::class, 'index'])->name('earnings');
    Route::get('/profile', [TeacherProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [TeacherProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [TeacherProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1')->name('profile.password');
});

Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/refund-policy', [PageController::class, 'refundPolicy'])->name('refund-policy');

Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// Public enquiry / contact / notify-me forms -> admin inbox (Batch 3).
// Honeypot in the controller + rate limiting here for spam protection.
Route::post('/enquiries', [PublicEnquiryController::class, 'store'])
    ->middleware('throttle:10,1')->name('enquiries.store');


/*
|--------------------------------------------------------------------------
| Aarem — custom Blade admin
|--------------------------------------------------------------------------
| Admin-role users only. No Filament. Meeting links and lesson video URLs
| are private fields and are never rendered on public pages.
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')->name('login.attempt');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

        Route::resource('levels', AcademicLevelController::class)->except('show');
        Route::resource('semesters', SemesterController::class)->except('show');
        Route::resource('programs', ProgramController::class)->except('show');
        // Pre-pivot admin bookmarks.
        Route::redirect('/classes', '/admin/semesters', 301);
        Route::redirect('/streams', '/admin/programs', 301);
        Route::resource('subjects', SubjectController::class)->except('show');
        // Batch 8 — teacher login link + revenue share.
        Route::get('/teachers/{teacher}/login', [TeacherController::class, 'loginForm'])->name('teachers.login');
        Route::post('/teachers/{teacher}/login', [TeacherController::class, 'saveLogin'])->name('teachers.login.save');
        Route::delete('/teachers/{teacher}/login', [TeacherController::class, 'unlinkLogin'])->name('teachers.login.unlink');
        Route::resource('teachers', TeacherController::class)->except('show');
        Route::resource('courses', CourseController::class)->except('show');
        Route::resource('chapters', ChapterController::class)->except('show');
        Route::resource('lessons', LessonController::class)->except('show');
        // Batch 7 — timetable/attendance/duplicate/cancel (before resource).
        Route::get('/live-classes/timetable', [LiveClassController::class, 'timetable'])->name('live-classes.timetable');
        Route::get('/live-classes/{liveClass}/attendance', [LiveClassController::class, 'attendance'])->name('live-classes.attendance');
        Route::get('/live-classes/{liveClass}/attendance.csv', [LiveClassController::class, 'attendanceCsv'])->name('live-classes.attendance-csv');
        Route::post('/live-classes/{liveClass}/duplicate-weekly', [LiveClassController::class, 'duplicateWeekly'])->name('live-classes.duplicate-weekly');
        Route::post('/live-classes/{liveClass}/cancel', [LiveClassController::class, 'cancel'])->name('live-classes.cancel');
        Route::resource('live-classes', LiveClassController::class)->except('show');
        Route::resource('materials', StudyMaterialController::class)->except('show');
        Route::resource('articles', ArticleController::class)->except('show');
        Route::resource('testimonials', TestimonialController::class)->except('show');
        Route::resource('faqs', FaqController::class)->except('show');

        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
        Route::patch('/enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->name('enquiries.status');
        Route::delete('/enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('enquiries.destroy');

        Route::get('/enrolments', [AdminEnrolmentController::class, 'index'])->name('enrolments.index');
        Route::get('/enrolments/{enrolment}', [AdminEnrolmentController::class, 'show'])->name('enrolments.show');
        Route::patch('/enrolments/{enrolment}/review', [AdminEnrolmentController::class, 'review'])->name('enrolments.review');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/verify', [AdminOrderController::class, 'verify'])->name('orders.verify');
        Route::patch('/orders/{order}/refund', [AdminOrderController::class, 'refund'])->name('orders.refund');
        Route::resource('coupons', AdminCouponController::class)->except('show');

        // Batch 6 — curriculum manager + student progress.
        Route::get('/curriculum', [AdminCurriculumController::class, 'index'])->name('curriculum.index');
        Route::get('/curriculum/{course}', [AdminCurriculumController::class, 'show'])->name('curriculum.show');
        Route::get('/curriculum/{course}/progress', [AdminCurriculumController::class, 'progress'])->name('curriculum.progress');
        Route::post('/curriculum/reorder/{type}/{id}', [AdminCurriculumController::class, 'reorder'])
            ->whereIn('type', ['chapter', 'lesson'])->name('curriculum.reorder');
        Route::post('/curriculum/chapters/{chapter}/bulk-lessons', [AdminCurriculumController::class, 'bulkLessons'])->name('curriculum.bulk-lessons');

        Route::get('/students', [AdminStudentController::class, 'index'])->name('students.index');
        Route::get('/students/{student}', [AdminStudentController::class, 'show'])->name('students.show');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

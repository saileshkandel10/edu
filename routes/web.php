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
use App\Http\Controllers\EnquiryController as PublicEnquiryController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Aarem — public website routes (database-driven)
|--------------------------------------------------------------------------
| All public content comes from the database, managed in the custom Blade
| admin below (/admin/*). Structure (pivot 2026-12-13): Bachelor/Master
| degree levels, programs (BBA/BBM/BIM/BBS/MBA/MBS) and semesters.
| Student accounts, enrolment, payments and LMS arrive in Batches 4-7.
*/

Route::get('/', [PageController::class, 'home'])->name('home');

Route::get('/courses', [PageController::class, 'courses'])->name('courses.index');
Route::get('/courses/{slug}', [PageController::class, 'course'])->name('courses.show');

Route::get('/levels/{level}', [PageController::class, 'level'])->name('levels.show');

Route::get('/programs/{program}', [PageController::class, 'program'])->name('programs.show');

// Pre-pivot school URLs: 301 to the closest Bachelor/Master equivalent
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

Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/register', [PageController::class, 'register'])->name('register');

Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');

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
        Route::resource('teachers', TeacherController::class)->except('show');
        Route::resource('courses', CourseController::class)->except('show');
        Route::resource('chapters', ChapterController::class)->except('show');
        Route::resource('lessons', LessonController::class)->except('show');
        Route::resource('live-classes', LiveClassController::class)->except('show');
        Route::resource('materials', StudyMaterialController::class)->except('show');
        Route::resource('articles', ArticleController::class)->except('show');
        Route::resource('testimonials', TestimonialController::class)->except('show');
        Route::resource('faqs', FaqController::class)->except('show');

        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
        Route::patch('/enquiries/{enquiry}/status', [EnquiryController::class, 'updateStatus'])->name('enquiries.status');
        Route::delete('/enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('enquiries.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

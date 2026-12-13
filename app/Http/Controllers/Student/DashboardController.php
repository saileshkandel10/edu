<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LiveClass;
use App\Models\Order;
use App\Support\CourseProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('program.academicLevel');
        $enrolments = $user->enrolments()->with('course:id,title,slug,thumbnail,type,price,discount_price')->get();

        // In-app notices: latest reviewed enrolments (approved/rejected).
        $notices = $enrolments
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNotNull('reviewed_at')
            ->sortByDesc('reviewed_at')
            ->take(3);

        $approvedCourseIds = $enrolments->where('status', 'approved')->pluck('course_id');
        $activeCourseIds = $enrolments->whereIn('status', ['pending', 'approved', 'completed'])->pluck('course_id');

        // Recommended: published courses for the student's program,
        // same-semester first, excluding already-requested courses.
        $recommended = Course::published()
            ->when($user->program_id, fn ($q) => $q->whereHas('programs', fn ($p) => $p->where('programs.id', $user->program_id)))
            ->whereNotIn('id', $activeCourseIds)
            ->with(['academicLevel:id,slug,name', 'semester:id,name,semester_number',
                'programs:id,slug,name,academic_level_id', 'subject:id,name,slug', 'teachers:id,name'])
            ->orderByRaw('CASE WHEN semester_id IN (SELECT id FROM semesters WHERE semester_number = ?) THEN 0 ELSE 1 END', [(int) $user->semester_number])
            ->orderBy('sort_order')->orderBy('id')
            ->take(6)->get();

        // Upcoming live classes for approved courses. Meeting links are
        // never selected here — joining arrives in Batch 7.
        $liveClasses = LiveClass::upcoming()
            ->whereIn('course_id', $approvedCourseIds)
            ->select(['id', 'course_id', 'teacher_id', 'title', 'topic', 'starts_at', 'duration_minutes', 'status', 'sort_order'])
            ->with(['course:id,title,slug', 'teacher:id,name'])
            ->upcomingOrder()->take(6)->get();

        // Paid orders by course (Paid badge + invoice links, Batch 5).
        $paidOrders = Order::where('user_id', $user->id)->where('status', 'paid')
            ->latest('paid_at')->get()->unique('course_id')->keyBy('course_id');

        // Batch 6 — continue learning: approved courses with lessons,
        // most recently opened first.
        $continueLearning = $enrolments->whereIn('status', ['approved', 'completed'])
            ->map(fn ($e) => ['enrolment' => $e, 'progress' => CourseProgress::forUser($e->course, $user)])
            ->filter(fn ($row) => $row['progress']['total'] > 0 && $row['progress']['percent'] < 100)
            ->values();

        return view('student.dashboard', compact('user', 'enrolments', 'notices', 'recommended', 'liveClasses', 'paidOrders', 'continueLearning'));
    }

    public function myCourses(Request $request): View
    {
        $user = $request->user();
        $enrolments = $user->enrolments()
            ->whereIn('status', ['approved', 'completed'])
            ->with(['course' => fn ($q) => $q->with(['teachers:id,name', 'programs:id,name,academic_level_id', 'semester:id,name,semester_number'])])
            ->get();

        $liveClasses = LiveClass::upcoming()
            ->whereIn('course_id', $enrolments->pluck('course_id'))
            ->select(['id', 'course_id', 'teacher_id', 'title', 'topic', 'starts_at', 'duration_minutes', 'status', 'sort_order'])
            ->with(['course:id,title,slug', 'teacher:id,name'])
            ->upcomingOrder()->get()
            ->groupBy('course_id');

        $paidOrders = Order::where('user_id', $user->id)->where('status', 'paid')
            ->latest('paid_at')->get()->unique('course_id')->keyBy('course_id');

        // Batch 6 — per-course lesson progress.
        $progressByCourse = $enrolments->mapWithKeys(fn ($e) => [$e->course_id => CourseProgress::forUser($e->course, $user)]);

        return view('student.my-courses', compact('user', 'enrolments', 'liveClasses', 'paidOrders', 'progressByCourse'));
    }
}

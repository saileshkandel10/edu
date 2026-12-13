<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassAttendance;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\LiveClass;
use App\Models\Order;
use App\Support\TeacherAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Batch 8 — teacher dashboard overview (own courses/classes only). */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());
        $courses = TeacherAccess::courses($teacher);
        $courseIds = $courses->pluck('id')->all();

        $enrolledCounts = Enrolment::whereIn('course_id', $courseIds)
            ->whereIn('status', ['approved', 'completed'])
            ->selectRaw('course_id, count(*) as total')->groupBy('course_id')
            ->pluck('total', 'course_id');
        $pending = Enrolment::whereIn('course_id', $courseIds)->pending()
            ->with(['user:id,name,email,phone', 'course:id,title'])
            ->latest('requested_at')->take(8)->get();
        $upcoming = LiveClass::where('teacher_id', $teacher->id)
            ->where('status', 'scheduled')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '>=', now()->subHours(3)))
            ->with('course:id,title')->upcomingOrder()->take(6)->get();
        $recentAttendance = ClassAttendance::whereHas('liveClass',
            fn ($q) => $q->where('teacher_id', $teacher->id))
            ->with(['user:id,name', 'liveClass:id,title,starts_at'])
            ->latest('joined_at')->take(8)->get();

        // Average completion across own courses with lessons.
        $lessonIds = Lesson::join('chapters', 'chapters.id', '=', 'lessons.chapter_id')
            ->whereIn('chapters.course_id', $courseIds)
            ->where('lessons.status', 'published')->pluck('lessons.id');
        $approvedStudentIds = Enrolment::whereIn('course_id', $courseIds)
            ->whereIn('status', ['approved', 'completed'])->pluck('user_id')->unique();
        $avgPercent = 0;
        if ($lessonIds->isNotEmpty() && $approvedStudentIds->isNotEmpty()) {
            $done = LessonProgress::whereIn('lesson_id', $lessonIds)
                ->whereIn('user_id', $approvedStudentIds)
                ->whereNotNull('completed_at')->count();
            $avgPercent = (int) round($done / ($lessonIds->count() * $approvedStudentIds->count()) * 100);
        }

        // Earnings mini-card (estimate only, same math as Earnings page).
        $share = $teacher->revenue_share_percent === null
            ? null : (float) $teacher->revenue_share_percent;
        $paidGross = (float) Order::whereIn('course_id', $courseIds)->where('status', 'paid')->sum('total');
        $paidGrossMonth = (float) Order::whereIn('course_id', $courseIds)->where('status', 'paid')
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total');

        return view('teacher.dashboard', [
            'teacher' => $teacher,
            'courses' => $courses,
            'enrolledCounts' => $enrolledCounts,
            'pending' => $pending,
            'pendingCount' => Enrolment::whereIn('course_id', $courseIds)->pending()->count(),
            'upcoming' => $upcoming,
            'recentAttendance' => $recentAttendance,
            'totalStudents' => $approvedStudentIds->count(),
            'avgPercent' => $avgPercent,
            'lessonsCount' => $lessonIds->count(),
            'attendanceTotal' => ClassAttendance::whereHas('liveClass',
                fn ($q) => $q->where('teacher_id', $teacher->id))->count(),
            'earnings' => [
                'share' => $share,
                'gross' => $paidGross,
                'estimate' => $share === null ? null : round($paidGross * $share / 100, 2),
                'estimateMonth' => $share === null ? null : round($paidGrossMonth * $share / 100, 2),
            ],
            'studentsBars' => $courses->map(fn ($course) => [
                'label' => $course->title,
                'value' => (int) ($enrolledCounts[$course->id] ?? 0),
                'sub' => ucfirst($course->status),
            ])->sortByDesc('value')->values()->all(),
        ]);
    }
}

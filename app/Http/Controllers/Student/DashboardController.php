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

        // Batch 7 — live classes the student may join (approved courses
        // + program/semester classes). Meeting links are never selected;
        // joining goes through the checked redirect endpoint.
        $liveClasses = LiveClass::accessibleTo($user)
            ->where('status', 'scheduled')
            ->where(fn ($q) => $q->whereNull('starts_at')
                ->orWhere('starts_at', '>=', now()->subDay()))
            ->select(['id', 'course_id', 'teacher_id', 'program_id', 'semester_id', 'title', 'topic',
                'starts_at', 'duration_minutes', 'platform', 'status', 'recording_available', 'sort_order'])
            ->selectRaw('(recording_url IS NOT NULL) as has_recording')
            ->with(['course:id,title,slug', 'teacher:id,name', 'program:id,name', 'semester:id,name,semester_number'])
            ->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->orderBy('sort_order')
            ->get()
            ->filter(fn (LiveClass $c) => ! $c->starts_at || $c->ends_at->gte(now()))
            ->take(6)->values();

        // Next dated class + in-app reminders for the next 24 hours.
        $nextLiveClass = $liveClasses->first(fn (LiveClass $c) => $c->starts_at);
        $classReminders = $liveClasses->filter(fn (LiveClass $c) => $c->starts_at
            && $c->starts_at->between(now()->subMinutes(LiveClass::JOIN_EARLY_MINUTES), now()->addDay()))
            ->values();

        // Paid orders by course (Paid badge + invoice links, Batch 5).
        $paidOrders = Order::where('user_id', $user->id)->where('status', 'paid')
            ->latest('paid_at')->get()->unique('course_id')->keyBy('course_id');

        // Batch 6 — continue learning: approved courses with lessons,
        // most recently opened first.
        $progressRows = $enrolments->whereIn('status', ['approved', 'completed'])
            ->map(fn ($e) => ['enrolment' => $e, 'progress' => CourseProgress::forUser($e->course, $user)])
            ->values();
        $continueLearning = $progressRows
            ->filter(fn ($row) => $row['progress']['total'] > 0 && $row['progress']['percent'] < 100)
            ->values();

        // Premium dashboard infographics — real aggregates only.
        $lessonsTotal = (int) $progressRows->sum(fn ($r) => $r['progress']['total']);
        $lessonsDone = (int) $progressRows->sum(fn ($r) => $r['progress']['completed']);
        $stats = [
            'enrolled' => $enrolments->whereIn('status', ['approved', 'completed'])->count(),
            'pending' => $enrolments->where('status', 'pending')->count(),
            'lessonsDone' => $lessonsDone,
            'lessonsTotal' => $lessonsTotal,
            'overallPercent' => $lessonsTotal > 0 ? (int) round($lessonsDone / $lessonsTotal * 100) : 0,
            'upcomingClasses' => $liveClasses->filter(fn (LiveClass $c) => $c->starts_at && $c->ends_at->gte(now()))->count(),
            'attended' => $user->classAttendance()->count(),
        ];
        $statusColors = ['approved' => '#16a34a', 'completed' => '#2E6ACC', 'pending' => '#FF6D0A', 'rejected' => '#dc2626', 'cancelled' => '#cbd5e1'];
        $statusMix = collect($statusColors)
            ->map(fn ($color, $status) => [
                'label' => ucfirst($status),
                'value' => $enrolments->where('status', $status)->count(),
                'color' => $color,
            ])
            ->filter(fn ($s) => $s['value'] > 0)->values()->all();
        $courseBars = $progressRows
            ->filter(fn ($r) => $r['progress']['total'] > 0)
            ->map(fn ($r) => [
                'label' => $r['enrolment']->course?->title ?? 'Course',
                'value' => $r['progress']['completed'],
                'sub' => $r['progress']['completed'].'/'.$r['progress']['total'].' lessons · '.$r['progress']['percent'].'%',
            ])->values()->all();

        return view('student.dashboard', compact('user', 'enrolments', 'notices', 'recommended', 'liveClasses', 'nextLiveClass', 'classReminders', 'paidOrders', 'continueLearning', 'stats', 'statusMix', 'courseBars'));
    }

    public function myCourses(Request $request): View
    {
        $user = $request->user();
        $enrolments = $user->enrolments()
            ->whereIn('status', ['approved', 'completed'])
            ->with(['course' => fn ($q) => $q->with(['teachers:id,name', 'programs:id,name,academic_level_id', 'semester:id,name,semester_number'])])
            ->get();

        // Batch 7 — next class (or TBA) per course, join state included.
        $liveClasses = LiveClass::whereIn('course_id', $enrolments->pluck('course_id'))
            ->where('status', 'scheduled')
            ->where(fn ($q) => $q->whereNull('starts_at')
                ->orWhere('starts_at', '>=', now()->subDay()))
            ->select(['id', 'course_id', 'teacher_id', 'program_id', 'semester_id', 'title', 'topic',
                'starts_at', 'duration_minutes', 'platform', 'status', 'recording_available', 'sort_order'])
            ->selectRaw('(recording_url IS NOT NULL) as has_recording')
            ->with(['course:id,title,slug', 'teacher:id,name', 'program:id,name', 'semester:id,name,semester_number'])
            ->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->orderBy('sort_order')
            ->get()
            ->filter(fn (LiveClass $c) => ! $c->starts_at || $c->ends_at->gte(now()) || $c->recording_available)
            ->groupBy('course_id')
            ->map(fn ($group) => $group->take(3));

        $paidOrders = Order::where('user_id', $user->id)->where('status', 'paid')
            ->latest('paid_at')->get()->unique('course_id')->keyBy('course_id');

        // Batch 6 — per-course lesson progress.
        $progressByCourse = $enrolments->mapWithKeys(fn ($e) => [$e->course_id => CourseProgress::forUser($e->course, $user)]);

        return view('student.my-courses', compact('user', 'enrolments', 'liveClasses', 'paidOrders', 'progressByCourse'));
    }
}

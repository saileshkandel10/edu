<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ClassAttendance;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\LessonProgress;
use App\Notifications\EnrolmentReviewed;
use App\Support\CourseProgress;
use App\Support\StudentProfile;
use App\Support\TeacherAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Batch 8 — students + enrolment review for the teacher's own courses. */
class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());
        $courseIds = TeacherAccess::courseIds($teacher);

        $pending = Enrolment::whereIn('course_id', $courseIds)->pending()
            ->with(['user.program:id,name', 'course:id,title'])
            ->latest('requested_at')->get();

        $courses = TeacherAccess::courses($teacher);
        foreach ($courses as $course) {
            $course->enrolled_count = $course->enrolments()
                ->whereIn('status', ['approved', 'completed'])->count();
        }

        return view('teacher.students.index', compact('teacher', 'pending', 'courses'));
    }

    /** Enrolled students of one own course: progress + attendance. */
    public function course(Request $request, Course $course): View
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertCourse($teacher, $course);

        $lessonIds = CourseProgress::orderedLessons($course)->pluck('id');
        $total = $lessonIds->count();
        $classIds = $course->liveClasses()->pluck('id');

        $students = $course->enrolments()
            ->whereIn('status', ['approved', 'completed'])
            ->with('user.program:id,name')
            ->get()
            ->map(function (Enrolment $enrolment) use ($lessonIds, $total, $classIds) {
                $completed = LessonProgress::where('user_id', $enrolment->user_id)
                    ->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')->count();
                $enrolment->completed_lessons = $completed;
                $enrolment->percent = $total > 0 ? (int) round($completed / $total * 100) : 0;
                $enrolment->attendance_count = ClassAttendance::where('user_id', $enrolment->user_id)
                    ->whereIn('live_class_id', $classIds)->count();

                return $enrolment;
            })
            ->sortByDesc('percent')->values();

        return view('teacher.students.course', compact('teacher', 'course', 'students', 'total'));
    }

    /** Approve/reject a pending enrolment for an own course. */
    public function review(Request $request, Enrolment $enrolment): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertCourse($teacher, (int) $enrolment->course_id);

        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($enrolment->status !== 'pending') {
            return back()->withErrors(['decision' => 'Only a pending enrolment can be reviewed.']);
        }

        $enrolment->update([
            'status' => $validated['decision'],
            'note' => $validated['note'] ?? null,
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        // Same notification as admin review; mail only when SMTP set.
        if (StudentProfile::mailConfigured()) {
            try {
                $enrolment->load('course:id,title');
                $enrolment->user->notify(new EnrolmentReviewed($enrolment));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', 'Enrolment '.$validated['decision'].' for '.$enrolment->user->name.'.');
    }
}

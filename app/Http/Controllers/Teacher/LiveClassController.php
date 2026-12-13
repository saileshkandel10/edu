<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Support\TeacherAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Batch 8 — teacher's own live classes. teacher_id is always forced to
 * the signed-in teacher; course must be one of their courses.
 * Meeting links are visible only here (own classes) and to enrolled
 * students via the checked join redirect — never public.
 */
class LiveClassController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());
        $classes = LiveClass::where('teacher_id', $teacher->id)
            ->with('course:id,title')->withCount('attendance')
            ->orderByRaw('starts_at IS NULL')->orderByDesc('starts_at')->orderBy('sort_order')
            ->paginate(20);

        return view('teacher.live-classes.index', compact('teacher', 'classes'));
    }

    public function create(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());

        return view('teacher.live-classes.form', [
            'teacher' => $teacher,
            'liveClass' => null,
            'courses' => TeacherAccess::courses($teacher),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        $data = $this->validated($request, $teacher);
        LiveClass::create([...$data, 'teacher_id' => $teacher->id, 'featured' => false]);

        return redirect()->route('teacher.live-classes.index')
            ->with('success', 'Live class scheduled. Enrolled students see it in their timetable; the meeting link stays private.');
    }

    public function edit(Request $request, LiveClass $liveClass): View
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLiveClass($teacher, $liveClass);

        return view('teacher.live-classes.form', [
            'teacher' => $teacher,
            'liveClass' => $liveClass,
            'courses' => TeacherAccess::courses($teacher),
        ]);
    }

    public function update(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLiveClass($teacher, $liveClass);
        $liveClass->update($this->validated($request, $teacher));

        return redirect()->route('teacher.live-classes.index')->with('success', 'Live class saved.');
    }

    public function cancel(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLiveClass($teacher, $liveClass);
        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:500']]);
        $liveClass->update(['status' => 'cancelled', 'cancel_reason' => $data['cancel_reason'] ?? null]);

        return back()->with('success', 'Class cancelled. Enrolled students see the cancellation in their timetable.');
    }

    /** Copy weekly for the next 4 or 8 weeks (same NPT time and link). */
    public function duplicateWeekly(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLiveClass($teacher, $liveClass);
        $data = $request->validate(['weeks' => ['required', 'integer', 'in:4,8']]);

        if (! $liveClass->starts_at) {
            return back()->with('error', 'Set a date & time first, then duplicate weekly.');
        }

        for ($i = 1; $i <= $data['weeks']; $i++) {
            $copy = $liveClass->replicate(['cancel_reason']);
            $copy->starts_at = $liveClass->starts_at->copy()->addWeeks($i);
            $copy->status = 'scheduled';
            $copy->featured = false;
            $copy->save();
        }

        return back()->with('success', "Created {$data['weeks']} weekly occurrences of \"{$liveClass->title}\".");
    }

    public function attendance(Request $request, LiveClass $liveClass): View
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLiveClass($teacher, $liveClass);
        $liveClass->load(['course:id,title', 'attendance.user:id,name,email,phone,program_id,semester_number']);

        return view('teacher.live-classes.attendance', compact('teacher', 'liveClass'));
    }

    public function attendanceCsv(Request $request, LiveClass $liveClass): StreamedResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLiveClass($teacher, $liveClass);
        $rows = $liveClass->attendance()->with('user:id,name,email,phone')->get();

        return response()->streamDownload(function () use ($liveClass, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Live class', $liveClass->title]);
            fputcsv($out, ['Schedule (NPT)', $liveClass->schedule_label]);
            fputcsv($out, []);
            fputcsv($out, ['Student', 'Email', 'Phone/WhatsApp', 'Joined at (NPT)']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->user?->name, $row->user?->email, $row->user?->phone,
                    $row->joined_at->copy()->timezone('Asia/Kathmandu')->format('Y-m-d h:i A')]);
            }
            fclose($out);
        }, 'attendance-live-class-'.$liveClass->id.'.csv', ['Content-Type' => 'text/csv']);
    }

    private function validated(Request $request, $teacher): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'topic' => ['nullable', 'string', 'max:255'],
            'course_id' => ['nullable', Rule::in(TeacherAccess::courseIds($teacher))],
            'starts_at' => ['nullable', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'platform' => ['nullable', 'in:zoom,google_meet,other'],
            'meeting_link' => ['nullable', 'url', 'max:500'],
            'recording_url' => ['nullable', 'url', 'max:500'],
            'recording_available' => ['nullable', 'boolean'],
            'status' => ['required', 'in:draft,scheduled,completed,cancelled'],
        ]);
        $data['recording_available'] = $request->boolean('recording_available');
        $data['duration_minutes'] = ($data['duration_minutes'] ?? null) ?: 60;
        // Form time is Nepal time; app timezone is Asia/Kathmandu, but
        // parse explicitly so it stays correct if that ever changes.
        if (! empty($data['starts_at'])) {
            $data['starts_at'] = Carbon::parse($data['starts_at'], 'Asia/Kathmandu');
        }
        // Keep program/semester/subject from the course when linked.
        if (! empty($data['course_id'])) {
            $course = $teacher->courses()->find($data['course_id']);
            $data['program_id'] = $course?->programs()->first()?->id;
            $data['semester_id'] = $course?->semester_id;
            $data['subject_id'] = $course?->subject_id;
        }

        return $data;
    }
}

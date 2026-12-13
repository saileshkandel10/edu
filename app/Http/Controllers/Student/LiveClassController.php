<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassAttendance;
use App\Models\LiveClass;
use App\Support\VideoEmbed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Batch 7 — student live-class timetable, join redirect and recordings.
 *
 * Privacy rule: meeting_link / recording_url are NEVER rendered into a
 * page. Joining goes through join() below, which re-checks enrolment
 * access + the join window (15 min before → class end), records
 * attendance, and only then redirects to the meeting URL.
 */
class LiveClassController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = now();

        // Accessible classes: live/upcoming/TBA, recently cancelled (so the
        // student sees why), and past classes with a visible recording.
        $classes = LiveClass::accessibleTo($user)
            ->where(function ($q) use ($now) {
                $q->where(fn ($s) => $s->where('status', 'scheduled')
                        ->where(fn ($d) => $d->whereNull('starts_at')
                            ->orWhere('starts_at', '>=', $now->copy()->subDay())))
                    ->orWhere(fn ($s) => $s->where('status', 'cancelled')
                        ->where('starts_at', '>=', $now->copy()->subDays(7)))
                    ->orWhere(fn ($s) => $s->whereIn('status', ['scheduled', 'completed'])
                        ->where('recording_available', true)
                        ->whereNotNull('recording_url')
                        ->where('starts_at', '<', $now));
            })
            // Never select the private links for listing pages.
            ->select(['id', 'course_id', 'teacher_id', 'program_id', 'semester_id', 'subject_id',
                'title', 'topic', 'starts_at', 'duration_minutes', 'platform', 'status',
                'cancel_reason', 'recording_available', 'featured', 'sort_order'])
            ->selectRaw('(recording_url IS NOT NULL) as has_recording')
            ->with(['course:id,title,slug', 'teacher:id,name', 'program:id,name',
                'semester:id,name,semester_number', 'subject:id,name'])
            ->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->orderBy('sort_order')
            ->get()
            ->filter(fn (LiveClass $c) => $c->status !== 'scheduled' || ! $c->starts_at
                || $c->ends_at->gte($now) || $c->recording_available)
            ->values();

        $tz = 'Asia/Kathmandu';
        $todayEnd = $now->copy()->timezone($tz)->endOfDay();
        $weekEnd = $now->copy()->timezone($tz)->endOfWeek();

        $groups = [
            'Today' => $classes->filter(fn ($c) => $c->starts_at && $c->status === 'scheduled'
                && $c->starts_at->lte($todayEnd) && $c->ends_at->gte($now))->values(),
            'This Week' => $classes->filter(fn ($c) => $c->starts_at && $c->status === 'scheduled'
                && $c->starts_at->gt($todayEnd) && $c->starts_at->lte($weekEnd))->values(),
            'Later' => $classes->filter(fn ($c) => $c->status === 'scheduled'
                && (! $c->starts_at || $c->starts_at->gt($weekEnd)))->values(),
            'Cancelled & Recordings' => $classes->filter(fn ($c) => $c->status === 'cancelled'
                || ($c->starts_at && $c->ends_at->lt($now)))->values(),
        ];

        return view('student.live-classes.index', compact('user', 'groups'));
    }

    /** Checked join: access + window + attendance, then redirect away. */
    public function join(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $user = $request->user();

        abort_unless($liveClass->accessibleBy($user), 403,
            'This live class is for enrolled students only.');

        if ($liveClass->status === 'cancelled') {
            return back()->with('error', 'This class was cancelled'
                .($liveClass->cancel_reason ? ': '.$liveClass->cancel_reason : '.'));
        }
        if (! $liveClass->starts_at) {
            return back()->with('error', 'Schedule to be announced — the academy will confirm the class time.');
        }
        if (now()->lt($liveClass->join_opens_at)) {
            return back()->with('error', 'Joining opens 15 minutes before class ('
                .$liveClass->join_opens_at->timezone('Asia/Kathmandu')->format('h:i A').' NPT).');
        }
        if (now()->gt($liveClass->ends_at)) {
            return back()->with('error', 'This class has ended.'
                .($liveClass->recording_visible ? ' Watch the recording from your timetable.' : ''));
        }
        if (! $liveClass->meeting_link) {
            return back()->with('error', 'The meeting link is not added yet — please ask the academy on WhatsApp.');
        }

        ClassAttendance::firstOrCreate(
            ['live_class_id' => $liveClass->id, 'user_id' => $user->id],
            ['joined_at' => now()]
        );

        return redirect()->away($liveClass->meeting_link);
    }

    /** Recording player for enrolled students (allowlisted embeds only). */
    public function recording(Request $request, LiveClass $liveClass): View
    {
        abort_unless($liveClass->accessibleBy($request->user()), 403,
            'Recordings are for enrolled students only.');
        abort_unless($liveClass->recording_visible, 404);

        $liveClass->load(['course:id,title,slug', 'teacher:id,name']);
        $embed = VideoEmbed::fromUrl($liveClass->recording_url);

        return view('student.live-classes.recording', compact('liveClass', 'embed'));
    }
}

<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrolment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EnrolmentController extends Controller
{
    /** Confirmation page (guests are sent to login, then back here). */
    public function create(Request $request, Course $course): View|RedirectResponse
    {
        abort_unless($course->status === 'published', 404);
        $course->load(['teachers:id,name', 'programs:id,name,academic_level_id', 'semester:id,name,semester_number', 'subject:id,name']);

        $existing = $request->user()->enrolmentFor($course->id);
        if ($existing && in_array($existing->status, Enrolment::ACTIVE_STATUSES, true)) {
            return redirect()->route('dashboard')
                ->with('success', 'You already have a '.$existing->status.' enrolment for "'.$course->title.'".');
        }

        return view('student.enrol', ['course' => $course, 'user' => $request->user()]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->status === 'published', 404);
        $user = $request->user();

        $enrolment = DB::transaction(function () use ($user, $course) {
            $existing = Enrolment::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->whereIn('status', Enrolment::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $isFree = $course->effective_price !== null && (float) $course->effective_price <= 0;

            return Enrolment::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'status' => $isFree ? 'approved' : 'pending',
                'requested_at' => now(),
                'reviewed_at' => $isFree ? now() : null,
            ]);
        });

        if (! $enrolment->wasRecentlyCreated) {
            return redirect()->route('dashboard')
                ->with('success', 'You already have a '.$enrolment->status.' enrolment for "'.$course->title.'".');
        }

        if ($enrolment->status === 'approved') {
            return redirect()->route('my-courses')
                ->with('success', 'You are enrolled in "'.$course->title.'" — this course is free.');
        }

        return redirect()->route('dashboard')
            ->with('success', $course->effective_price === null
                ? 'Enrolment requested for "'.$course->title.'". Fees are to be announced — the academy will confirm on WhatsApp.'
                : 'Enrolment requested for "'.$course->title.'". Complete payment from checkout to confirm your seat, or the academy will guide you on WhatsApp.');
    }

    /** Student cancels their own pending request. */
    public function cancel(Request $request, Enrolment $enrolment): RedirectResponse
    {
        abort_unless($enrolment->user_id === $request->user()->id, 403);

        if ($enrolment->status !== 'pending') {
            return back()->with('error', 'Only a pending enrolment request can be cancelled.');
        }

        $enrolment->update(['status' => 'cancelled']);

        return back()->with('success', 'Your enrolment request has been cancelled.');
    }
}

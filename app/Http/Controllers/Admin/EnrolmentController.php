<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Program;
use App\Notifications\EnrolmentReviewed;
use App\Support\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrolmentController extends Controller
{
    public function index(Request $request): View
    {
        $enrolments = Enrolment::query()
            ->with(['user:id,name,email,phone,program_id,semester_number,university', 'user.program:id,name', 'course:id,title,slug'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('course_id'), fn ($q) => $q->where('course_id', $request->integer('course_id')))
            ->when($request->filled('program_id'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('program_id', $request->integer('program_id'))))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('requested_at')->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.enrolments.index', [
            'enrolments' => $enrolments,
            'courses' => Course::orderBy('title')->get(['id', 'title']),
            'programs' => Program::orderBy('sort_order')->get(['id', 'name']),
            'statuses' => Enrolment::STATUSES,
            'pendingCount' => Enrolment::pending()->count(),
        ]);
    }

    public function show(Enrolment $enrolment): View
    {
        $enrolment->load(['user.program.academicLevel', 'course', 'reviewer:id,name']);
        $studentEnrolments = $enrolment->user->enrolments()->with('course:id,title,slug')->get();

        return view('admin.enrolments.show', compact('enrolment', 'studentEnrolments'));
    }

    /** Approve or reject a pending request, with an optional note. */
    public function review(Request $request, Enrolment $enrolment): RedirectResponse
    {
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

        // Email only when real SMTP is configured; the student's
        // dashboard notice is shown either way.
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

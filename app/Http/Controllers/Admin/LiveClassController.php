<?php

namespace App\Http\Controllers\Admin;

use App\Models\LiveClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\Course;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;

class LiveClassController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => LiveClass::class,
            'route' => 'admin.live-classes',
            'singular' => 'Live Class',
            'plural' => 'Live Classes',
            'slug_from' => 'title',
            'search' => ['title', 'topic'],
            'columns' => [
                'Title' => 'title',
                'Program' => 'program.name',
                'Semester' => 'semester.name',
                'Subject' => 'subject.name',
                'Schedule' => 'schedule_label',
                'Platform' => 'platform_label',
                'Featured' => 'bool:featured',
                'Status' => 'badge:status',
            ],
            'fields' => [
                'title' => [
                    'label' => 'Title',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'topic' => [
                    'label' => 'Topic',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'course_id' => [
                    'label' => 'Course',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:courses,id'],
                    'model' => Course::class,
                    'option_label' => 'title',
                ],
                'teacher_id' => [
                    'label' => 'Teacher',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:teachers,id'],
                    'model' => Teacher::class,
                ],
                'program_id' => [
                    'label' => 'Program',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:programs,id'],
                    'model' => Program::class,
                ],
                'semester_id' => [
                    'label' => 'Semester',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:semesters,id'],
                    'model' => Semester::class,
                    'option_label' => 'admin_label',
                ],
                'subject_id' => [
                    'label' => 'Subject',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:subjects,id'],
                    'model' => Subject::class,
                ],
                'starts_at' => [
                    'label' => 'Date & time, Nepal time (blank = schedule to be announced)',
                    'type' => 'datetime',
                    'rules' => ['nullable', 'date'],
                    'help' => 'Asia/Kathmandu time. Students can join from 15 minutes before start until the class ends; the meeting link is never shown publicly or in page source.',
                ],
                'duration_minutes' => [
                    'label' => 'Duration (minutes, default 60)',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:5', 'max:600'],
                ],
                'platform' => [
                    'label' => 'Platform',
                    'type' => 'select',
                    'rules' => ['nullable', 'in:zoom,google_meet,other'],
                    'options' => ['' => 'Auto-detect from meeting link', 'zoom' => 'Zoom', 'google_meet' => 'Google Meet', 'other' => 'Other / custom link'],
                    'help' => 'Zoom and Google Meet links are detected automatically; choose manually only for other platforms.',
                ],
                'meeting_link' => [
                    'label' => 'Meeting link (private — enrolled students only, never public)',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'recording_url' => [
                    'label' => 'Recording URL (private — enrolled students only)',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                    'help' => 'YouTube unlisted, Vimeo, Bunny or MP4 play in the student player. Shown only when "Recording available" is ticked.',
                ],
                'recording_available' => [
                    'label' => 'Recording available to enrolled students',
                    'type' => 'checkbox',
                    'rules' => ['nullable', 'boolean'],
                ],
                'featured' => [
                    'label' => 'Featured',
                    'type' => 'checkbox',
                    'rules' => ['nullable', 'boolean'],
                ],
                'sort_order' => [
                    'label' => 'Sort order',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:0'],
                ],
                'cancel_reason' => [
                    'label' => 'Cancellation reason (shown to enrolled students)',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string', 'max:500'],
                ],
                'status' => [
                    'label' => 'Status',
                    'type' => 'select',
                    'rules' => ['required', 'in:draft,scheduled,completed,cancelled'],
                    'options' => [
                        'draft' => 'Draft',
                        'scheduled' => 'Scheduled',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ],
                ],
            ],
            'with' => ['program', 'semester', 'subject', 'teacher', 'course'],
        ];
    }

    /** Week timetable (Batch 7): next 7 days + TBA, grouped by day (NPT). */
    public function timetable(): View
    {
        $classes = LiveClass::with(['course:id,title', 'teacher:id,name', 'program:id,name', 'semester:id,name'])
            ->withCount('attendance')
            ->where(fn ($q) => $q->whereNull('starts_at')
                ->orWhereBetween('starts_at', [now()->subDay(), now()->addDays(7)->endOfDay()]))
            ->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->orderBy('sort_order')
            ->get();

        $days = $classes->filter(fn (LiveClass $c) => $c->starts_at)
            ->groupBy(fn (LiveClass $c) => $c->starts_at->copy()->timezone('Asia/Kathmandu')->format('D, d M Y'));
        $tba = $classes->filter(fn (LiveClass $c) => ! $c->starts_at)->values();

        return view('admin.live-classes.timetable', compact('days', 'tba'));
    }

    public function attendance(LiveClass $liveClass): View
    {
        $liveClass->load(['course:id,title', 'teacher:id,name', 'program:id,name',
            'attendance.user:id,name,email,phone,program_id,semester_number']);

        return view('admin.live-classes.attendance', compact('liveClass'));
    }

    public function attendanceCsv(LiveClass $liveClass): StreamedResponse
    {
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

    /**
     * Recurring classes, pragmatic version: copy this class weekly for
     * the next 4 or 8 weeks (same Nepal time, link, course/program).
     * Each occurrence is a normal class the admin can edit/cancel.
     */
    public function duplicateWeekly(Request $request, LiveClass $liveClass): RedirectResponse
    {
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

        return back()->with('success', "Created {$data['weeks']} weekly occurrences of \"{$liveClass->title}\" (same time and meeting link). Edit or cancel any week from Live Classes.");
    }

    public function cancel(Request $request, LiveClass $liveClass): RedirectResponse
    {
        $data = $request->validate(['cancel_reason' => ['nullable', 'string', 'max:500']]);

        $liveClass->update(['status' => 'cancelled', 'cancel_reason' => $data['cancel_reason'] ?? null]);

        return back()->with('success', 'Class cancelled. Enrolled students see the cancellation'
            .($data['cancel_reason'] ?? null ? ' and reason' : '').' in their timetable.');
    }
}

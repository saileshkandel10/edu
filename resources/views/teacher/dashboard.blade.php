@extends('layouts.teacher')
@section('title', 'Teacher Dashboard')
@section('heading', 'Namaste, '.$teacher->name)
@section('content')
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5"><p class="caption text-muted">My courses</p><p class="font-heading text-3xl font-extrabold">{{ $courses->count() }}</p></div>
        <div class="card p-5"><p class="caption text-muted">Enrolled students</p><p class="font-heading text-3xl font-extrabold">{{ $totalStudents }}</p></div>
        <div class="card p-5"><p class="caption text-muted">Pending enrolments</p><p class="font-heading text-3xl font-extrabold">{{ $pendingCount }}</p>
            @if ($pendingCount > 0)<a href="{{ route('teacher.students.index') }}" class="caption font-semibold text-primary underline">Review now</a>@endif</div>
        <div class="card p-5"><p class="caption text-muted">Avg. lesson completion</p><p class="font-heading text-3xl font-extrabold">{{ $avgPercent }}%</p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-5 sm:p-6">
            <h2 class="font-heading text-lg font-bold">My courses</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($courses as $course)
                    <li class="flex flex-wrap items-center gap-3 rounded-xl border border-line px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $course->title }}</p>
                            <p class="caption text-muted">{{ $enrolledCounts[$course->id] ?? 0 }} enrolled · {{ ucfirst($course->status) }}</p>
                        </div>
                        <a href="{{ route('teacher.courses.curriculum', $course) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Curriculum</a>
                        <a href="{{ route('teacher.students.course', $course) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Students</a>
                    </li>
                @empty
                    <li class="text-sm text-muted">No courses assigned yet. Ask the academy admin to assign your courses.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <h2 class="font-heading text-lg font-bold">Upcoming live classes</h2>
                <a href="{{ route('teacher.live-classes.create') }}" class="btn ml-auto rounded-xl bg-primary px-4 py-2 text-sm text-white hover:bg-primary-dark">+ Schedule</a>
            </div>
            <ul class="mt-4 space-y-3">
                @forelse ($upcoming as $class)
                    <li class="rounded-xl border border-line px-4 py-3">
                        <p class="font-semibold">{{ $class->title }} <span class="chip bg-canvas text-muted">{{ $class->state_label }}</span></p>
                        <p class="caption text-muted">{{ $class->when_label }}@if ($class->course) · {{ $class->course->title }}@endif</p>
                    </li>
                @empty
                    <li class="text-sm text-muted">No upcoming classes. Schedule your first live class.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="font-heading text-lg font-bold">Pending enrolment requests</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($pending as $enrolment)
                    <li class="flex flex-wrap items-center gap-3 rounded-xl border border-line px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $enrolment->user->name }}</p>
                            <p class="caption text-muted">{{ $enrolment->course->title }} · {{ $enrolment->requested_at?->timezone('Asia/Kathmandu')->format('d M, h:i A') }} NPT</p>
                        </div>
                        <a href="{{ route('teacher.students.index') }}" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white">Review</a>
                    </li>
                @empty
                    <li class="text-sm text-muted">No pending requests. 🎉</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="font-heading text-lg font-bold">Recent attendance</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($recentAttendance as $row)
                    <li class="rounded-xl border border-line px-4 py-3">
                        <p class="font-semibold">{{ $row->user?->name }} <span class="caption font-medium text-muted">joined</span> {{ $row->liveClass?->title }}</p>
                        <p class="caption text-muted">{{ $row->joined_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }} NPT</p>
                    </li>
                @empty
                    <li class="text-sm text-muted">Attendance appears here when students join your live classes.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection

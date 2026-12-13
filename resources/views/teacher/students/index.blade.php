@extends('layouts.teacher')
@section('title', 'Students')
@section('heading', 'Students & Enrolments')
@section('content')
    <section class="card p-5 sm:p-6">
        <h2 class="font-heading text-lg font-bold">Pending enrolment requests ({{ $pending->count() }})</h2>
        <ul class="mt-4 space-y-3">
            @forelse ($pending as $enrolment)
                <li class="rounded-xl border border-line px-4 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold">{{ $enrolment->user->name }}</p>
                            <p class="caption text-muted">{{ $enrolment->course->title }} · {{ $enrolment->user->study_label ?? 'Program not set' }} · {{ $enrolment->user->email }}</p>
                        </div>
                        @if ($enrolment->user->whatsapp_url)
                            <a href="{{ $enrolment->user->whatsapp_url }}" target="_blank" rel="noopener" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">WhatsApp</a>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('teacher.enrolments.review', $enrolment) }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf @method('PATCH')
                        <input name="note" type="text" placeholder="Note to student (optional)" class="input min-w-52 flex-1" aria-label="Note to student">
                        <button name="decision" value="approved" class="btn rounded-xl bg-success px-4 py-2.5 text-sm text-white">Approve</button>
                        <button name="decision" value="rejected" class="btn rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">Reject</button>
                    </form>
                </li>
            @empty
                <li class="text-sm text-muted">No pending requests for your courses. 🎉</li>
            @endforelse
        </ul>
    </section>

    <section class="card mt-6 p-5 sm:p-6">
        <h2 class="font-heading text-lg font-bold">Enrolled students by course</h2>
        <ul class="mt-4 space-y-3">
            @forelse ($courses as $course)
                <li class="flex flex-wrap items-center gap-3 rounded-xl border border-line px-4 py-3">
                    <p class="min-w-0 flex-1 font-semibold">{{ $course->title }}
                        <span class="caption font-medium text-muted">· {{ $course->enrolled_count }} enrolled</span></p>
                    <a href="{{ route('teacher.students.course', $course) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">View students</a>
                </li>
            @empty
                <li class="text-sm text-muted">No courses assigned yet.</li>
            @endforelse
        </ul>
    </section>
@endsection

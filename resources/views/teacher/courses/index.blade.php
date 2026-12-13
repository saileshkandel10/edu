@extends('layouts.teacher')
@section('title', 'My Courses')
@section('heading', 'My Courses')
@section('content')
    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($courses as $course)
            <article class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="font-heading text-lg font-bold">{{ $course->title }}</h2>
                        <p class="caption text-muted">{{ $course->type_label }} · {{ ucfirst($course->status) }} · {{ $course->price_label }} (admin-managed)</p>
                    </div>
                    @if ($course->pending_count > 0)
                        <span class="chip bg-accent/15 text-heading">{{ $course->pending_count }} pending</span>
                    @endif
                </div>
                <p class="caption mt-3 text-muted">{{ $course->enrolled_count }} enrolled · {{ $course->lessons_total }} lessons</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('teacher.courses.curriculum', $course) }}" class="btn rounded-xl bg-primary px-4 py-2 text-sm text-white hover:bg-primary-dark">Curriculum</a>
                    <a href="{{ route('teacher.courses.edit', $course) }}" class="btn rounded-xl border border-line px-4 py-2 text-sm hover:border-primary hover:text-primary">Edit details</a>
                    <a href="{{ route('teacher.students.course', $course) }}" class="btn rounded-xl border border-line px-4 py-2 text-sm hover:border-primary hover:text-primary">Students</a>
                    <a href="{{ route('courses.show', $course->slug) }}" class="btn rounded-xl border border-line px-4 py-2 text-sm hover:border-primary hover:text-primary">Public page</a>
                </div>
            </article>
        @empty
            <div class="card p-8 text-center text-muted md:col-span-2">No courses assigned yet. Ask the academy admin to assign your courses.</div>
        @endforelse
    </div>
@endsection

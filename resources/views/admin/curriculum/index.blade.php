@extends('layouts.admin')
@section('title', 'Curriculum')
@section('content')
<h1 class="font-heading text-2xl font-bold text-heading">Curriculum Manager</h1>
<p class="caption mt-1 text-muted">Chapters, recorded lessons, ordering and student progress per course.</p>
<div class="mt-6 grid gap-4 md:grid-cols-2">
    @foreach ($courses as $course)
        <article class="rounded-2xl border border-line bg-white p-5 shadow-sm">
            <h2 class="h-card">{{ $course->title }}</h2>
            <p class="caption mt-1 text-muted">{{ $course->chapters_count }} chapters · {{ $course->lessons_count }} lessons · {{ $course->enrolments_count }} enrolments · {{ ucfirst($course->status) }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.curriculum.show', $course) }}" class="btn rounded-xl bg-primary px-4 py-2 text-white hover:brightness-95">Manage lessons</a>
                <a href="{{ route('admin.curriculum.progress', $course) }}" class="btn rounded-xl border border-line px-4 py-2 text-heading hover:border-primary hover:text-primary">Student progress</a>
            </div>
        </article>
    @endforeach
</div>
@endsection

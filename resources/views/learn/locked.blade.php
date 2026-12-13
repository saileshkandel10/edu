@extends('layouts.app')
@section('title', 'Lesson locked — Aarem')
@section('content')
<section class="section !py-16">
    <div class="wrap max-w-2xl text-center">
        <p class="text-5xl" aria-hidden="true">🔒</p>
        <h1 class="h-section mt-4">This lesson is for enrolled students</h1>
        <p class="lead mt-3 text-muted">“{{ $lesson->title }}” is part of <strong>{{ $course->title }}</strong>.
            @if ($enrolment?->status === 'pending')
                Your enrolment request is pending — the academy will approve it soon, then all lessons open here.
            @elseif ($enrolment?->status === 'rejected')
                Your previous enrolment request was not approved. Please contact the academy on WhatsApp.
            @else
                Enrol in the course to unlock all recorded lessons and notes.
            @endif
        </p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ route('courses.show', $course->slug) }}" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:brightness-95">View course &amp; enrol</a>
            <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I want to enrol in '.$course->title.'.') }}"
               target="_blank" rel="noopener" class="btn rounded-xl bg-success px-5 py-3 text-white hover:brightness-95">Ask on WhatsApp</a>
        </div>
    </div>
</section>
@endsection

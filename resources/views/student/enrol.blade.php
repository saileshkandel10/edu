@extends('layouts.app')
@section('title', 'Enrol — '.$course->title.' — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-lg">
        <div class="card p-7">
            <p class="caption font-semibold uppercase tracking-wide text-primary">Request Enrolment</p>
            <h1 class="h-sub mt-1">{{ $course->title }}</h1>
            <p class="mt-2 flex flex-wrap gap-1.5">
                @if ($course->program_label)<span class="chip bg-primary/10 text-primary">{{ $course->program_label }}</span>@endif
                @if ($course->semester)<span class="chip bg-primary/10 text-primary">{{ $course->semester->name }}</span>@endif
                <span class="chip bg-accent/15 text-navy">{{ $course->type_label }}</span>
            </p>
            <dl class="mt-5 space-y-2 text-[15px]">
                <div class="flex justify-between gap-4"><dt class="text-muted">Teacher</dt><dd class="font-semibold text-navy">{{ $course->teachers->pluck('name')->join(', ') ?: 'To be announced' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Price</dt><dd class="font-semibold text-navy">{{ $course->price_label }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Student</dt><dd class="font-semibold text-navy">{{ $user->name }}{{ $user->study_label ? ' · '.$user->study_label : '' }}</dd></div>
            </dl>
            <p class="mt-5 rounded-xl bg-accent/15 px-4 py-3 text-[15px] font-medium text-navy">
                No payment is taken online yet. After you request enrolment, the academy reviews it and confirms fees and payment details with you on WhatsApp.
            </p>
            <form class="mt-6" method="POST" action="{{ route('enrol.store', $course) }}">
                @csrf
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Request Enrolment</button>
            </form>
            <a href="{{ route('courses.show', $course->slug) }}" class="mt-3 block text-center text-[15px] font-semibold text-primary">Back to course</a>
        </div>
    </div>
</section>
@endsection

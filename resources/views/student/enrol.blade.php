@extends('layouts.app')
@section('title', 'Enrol — '.$course->title.' — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-lg">
        <div class="card p-7">
            <p class="caption font-semibold uppercase tracking-wide text-primary">Request Enrolment</p>
            <h1 class="h-sub mt-1">{{ $course->title }}</h1>
            <p class="mt-2 flex flex-wrap gap-1.5">
                @if ($course->program_label)<span class="chip bg-primary-light/60 text-primary-dark">{{ $course->program_label }}</span>@endif
                @if ($course->semester)<span class="chip bg-primary-light/60 text-primary-dark">{{ $course->semester->name }}</span>@endif
                <span class="chip bg-accent/15 text-heading">{{ $course->type_label }}</span>
            </p>
            <dl class="mt-5 space-y-2 text-[15px]">
                <div class="flex justify-between gap-4"><dt class="text-muted">Teacher</dt><dd class="font-semibold text-heading">{{ $course->teachers->pluck('name')->join(', ') ?: 'To be announced' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Price</dt><dd class="font-semibold text-heading">{{ $course->price_label }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Student</dt><dd class="font-semibold text-heading">{{ $user->name }}{{ $user->study_label ? ' · '.$user->study_label : '' }}</dd></div>
            </dl>
            @if ($course->effective_price === null)
                <p class="mt-5 rounded-xl bg-accent/15 px-4 py-3 text-[15px] font-medium text-heading">
                    Fees for this course are to be announced. Request enrolment and the academy will confirm fees
                    and payment details with you on WhatsApp.
                </p>
            @elseif ((float) $course->effective_price <= 0)
                <p class="mt-5 rounded-xl bg-success/10 px-4 py-3 text-[15px] font-medium text-heading">
                    This course is free — enrolment is confirmed instantly, no payment needed.
                </p>
            @else
                <p class="mt-5 rounded-xl bg-primary/10 px-4 py-3 text-[15px] font-medium text-heading">
                    You can pay online by eSewa, Khalti or manual receipt on the
                    <a href="{{ route('checkout.show', $course) }}" class="font-semibold text-primary underline">checkout page</a>,
                    or request enrolment first and pay after approval.
                </p>
            @endif
            <form class="mt-6" method="POST" action="{{ route('enrol.store', $course) }}">
                @csrf
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Request Enrolment</button>
            </form>
            <a href="{{ route('courses.show', $course->slug) }}" class="mt-3 block text-center text-[15px] font-semibold text-primary">Back to course</a>
        </div>
    </div>
</section>
@endsection

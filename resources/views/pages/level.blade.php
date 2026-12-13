@extends('layouts.app')
@section('title', $level->name . ' Online Tuition — Aarem')
@section('meta_description', $level->description)
@section('content')
<x-page-hero :eyebrow="$level->range_label" :title="$level->name . ' Online Tuition'" :desc="$level->description" />
<section class="section !pt-10">
    <div class="wrap">
        @if ($programs->isNotEmpty())
            <h2 class="h-sub">Programs</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($programs as $program)<x-program-card :program="$program" />@endforeach
            </div>
        @endif
        <h2 class="h-sub {{ $programs->isNotEmpty() ? 'mt-14' : '' }}">Subjects</h2>
        @if ($subjects->isNotEmpty())
            <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                @foreach ($subjects as $subject)<x-subject-card :subject="$subject" />@endforeach
            </div>
        @else
            <p class="mt-4 text-muted">Subjects will be published here soon.</p>
        @endif
        <h2 class="h-sub mt-14">Courses</h2>
        @if ($courses->isNotEmpty())
            <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($courses as $course)<x-course-card :course="$course" />@endforeach
            </div>
        @else
            <p class="mt-4 text-muted">Courses for this level will be published soon. Send an enquiry for guidance.</p>
        @endif
    </div>
</section>
@endsection

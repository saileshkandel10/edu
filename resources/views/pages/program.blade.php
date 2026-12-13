@extends('layouts.app')
@section('title', $program->name . ' Online Tuition — Aarem')
@section('meta_description', $program->description)
@section('content')
<x-page-hero :eyebrow="$program->academicLevel?->name" :title="$program->name . ' Online Tuition'" :desc="$program->description" />
<section class="section !pt-10">
    <div class="wrap">
        @if ($semesters->isNotEmpty())
            <h2 class="h-sub">Semesters</h2>
            <p class="mt-2 text-muted">Browse {{ $program->name }} courses by semester.</p>
            <div class="mt-5 flex flex-wrap gap-2">
                @foreach ($semesters as $semester)
                    <a href="{{ route('courses.index', ['program' => $program->slug, 'semester' => $semester->slug]) }}"
                       class="btn rounded-full border border-line bg-white px-4 py-2 text-heading hover:border-primary hover:text-primary">{{ $semester->name }}</a>
                @endforeach
            </div>
        @endif
        <h2 class="h-sub mt-14">Subjects in {{ $program->name }}</h2>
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
            <div class="card mt-6 p-8">
                <p class="text-muted">{{ $program->name }} courses will be published soon.</p>
                <button type="button" class="btn mt-4 rounded-xl bg-primary px-5 py-3 text-white"
                        @click="$dispatch('open-enquiry', { title: @js($program->name.' Enquiry'), type: 'course', subject: @js($program->name.' program enquiry') })">Send Enquiry</button>
            </div>
        @endif
        @if ($otherPrograms->isNotEmpty())
            <h2 class="h-sub mt-14">Other Programs</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($otherPrograms as $other)<x-program-card :program="$other" />@endforeach
            </div>
        @endif
    </div>
</section>
@endsection

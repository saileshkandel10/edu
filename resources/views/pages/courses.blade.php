@extends('layouts.app')
@section('title', 'Courses — Aarem')
@section('meta_description', 'Explore Aarem Online Educational Academy courses: Derivative Finance, Production and Operation Management, Management Accounting, Corporate Finance and online tuition for Class 8–12 (SEE & +2), BBA, BBM, BIM, MBA and MBS students in Nepal.')
@section('content')
<x-page-hero eyebrow="Courses" title="Explore Courses"
    desc="Online tuition courses for Class 8–12 (SEE & +2), Bachelor and Master level students. Filter by level, program and subject, or enquire on WhatsApp." />
<section class="section !pt-10">
    <div class="wrap">
        <form method="get" action="{{ route('courses.index') }}" class="card grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7" role="search">
            <div class="xl:col-span-2">
                <label class="label" for="q">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Course or subject…">
            </div>
            <div>
                <label class="label" for="level">Degree level</label>
                <select id="level" name="level" class="input">
                    <option value="">All levels</option>
                    @foreach ($levels as $lvl)
                        <option value="{{ $lvl->slug }}" @selected(($filters['level'] ?? '') === $lvl->slug)>{{ $lvl->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="program">Program</label>
                <select id="program" name="program" class="input">
                    <option value="">All programs</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->slug }}" @selected(($filters['program'] ?? '') === $program->slug)>{{ $program->name }} ({{ $program->academicLevel?->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="subject">Subject</label>
                <select id="subject" name="subject" class="input">
                    <option value="">All subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->slug }}" @selected(($filters['subject'] ?? '') === $subject->slug || ($filters['subject'] ?? '') === $subject->name)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="type">Course type</label>
                <select id="type" name="type" class="input">
                    <option value="">All types</option>
                    @foreach (['live' => 'Live', 'recorded' => 'Recorded', 'both' => 'Live + Recorded'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="semester">Semester</label>
                <select id="semester" name="semester" class="input">
                    <option value="">All semesters</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->slug }}" @selected(($filters['semester'] ?? '') === $semester->slug)>{{ $semester->academicLevel?->name }} · {{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="sort">Sort by</label>
                <select id="sort" name="sort" class="input">
                    @foreach (['newest' => 'Newest first', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Title A–Z'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4 xl:col-span-7">
                <button type="submit" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Apply Filters</button>
                <a href="{{ route('courses.index') }}" class="btn rounded-xl border border-line bg-white px-5 py-3 text-heading">Clear</a>
                <p class="caption ml-auto text-muted">{{ $courses->total() }} course(s) found</p>
            </div>
        </form>

        @if ($courses->isNotEmpty())
            <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($courses as $course)<x-course-card :course="$course" />@endforeach
            </div>
            {{ $courses->links() }}
        @else
            <div class="mt-8">
                <x-empty-state title="No courses match these filters" desc="Try a different program, semester or subject, or send an enquiry and we will guide you.">
                    <button type="button" class="btn mt-5 rounded-xl bg-primary px-5 py-3 text-white"
                            @click="$dispatch('open-enquiry', { title: 'Course Enquiry', type: 'course' })">Send Enquiry</button>
                </x-empty-state>
            </div>
        @endif
    </div>
</section>
@endsection

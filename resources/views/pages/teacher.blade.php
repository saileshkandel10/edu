@extends('layouts.app')
@section('title', $teacher->name . ' — Aarem Teachers')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($teacher->bio ?: $teacher->philosophy ?: 'Teacher profile at Aarem.')), 155))
@section('og_image', \App\Support\Media::url($teacher->photo, 'images/teacher-placeholder.svg'))
@section('content')
<section class="section">
    <div class="wrap grid items-start gap-12 lg:grid-cols-2">
        <img loading="lazy" src="{{ \App\Support\Media::url($teacher->photo, 'images/teacher-placeholder.svg') }}" alt="{{ $teacher->name }} photo"
             width="760" height="620" class="w-full rounded-3xl border border-line shadow-xl">
        <div>
            <p class="caption font-bold uppercase tracking-[0.14em] text-primary">Teacher Profile</p>
            <h1 class="h-section mt-2">{{ $teacher->name }}</h1>
            <dl class="mt-6 space-y-3 text-[15px]">
                <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Qualification</dt><dd class="text-muted">{{ $teacher->qualification ?: 'To be announced' }}</dd></div>
                <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Experience</dt><dd class="text-muted">{{ $teacher->experience ?: 'To be announced' }}</dd></div>
                <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Subjects</dt><dd class="text-muted">{{ $teacher->subjects_text ?: 'To be announced' }}</dd></div>
                <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Programs</dt><dd class="text-muted">{{ $teacher->levels_text ?: 'To be announced' }}</dd></div>
            </dl>
            @if ($teacher->philosophy)
                <h2 class="h-card mt-8">Teaching Philosophy</h2>
                <p class="mt-2 text-muted">{{ $teacher->philosophy }}</p>
            @endif
            @if ($teacher->bio)
                <p class="mt-3 text-muted">{{ $teacher->bio }}</p>
            @endif
            <div class="mt-7 flex flex-wrap gap-3">
                <button type="button" class="btn rounded-xl bg-primary px-5 py-3 text-white"
                        @click="$dispatch('open-enquiry', { title: @js('Teacher Enquiry: '.$teacher->name), type: 'general', subject: @js('Teacher enquiry: '.$teacher->name) })">Ask About Classes</button>
                <x-buttons :href="route('teachers.index')" variant="outline">All Teachers</x-buttons>
            </div>
        </div>
    </div>
    @if ($teacher->courses->isNotEmpty())
        <div class="wrap mt-16">
            <x-section-heading align="left" title="Courses Taught" />
            <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($teacher->courses as $course)<x-course-card :course="$course" />@endforeach
            </div>
        </div>
    @endif
</section>
@endsection

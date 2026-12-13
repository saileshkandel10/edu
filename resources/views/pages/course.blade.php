@extends('layouts.app')
@section('title', $course->title . ' — Aarem')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($course->subtitle ?: $course->description)), 155))
@section('og_image', \App\Support\Media::url($course->thumbnail, 'images/hero-teacher.svg'))
@push('head')
    {{-- Batch 9: Course JSON-LD, real fields only; offers only with a real price. --}}
    @php
        $courseLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->title,
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($course->description ?: $course->subtitle)), 300),
            'url' => route('courses.show', $course->slug),
            'provider' => [
                '@type' => 'EducationalOrganization',
                'name' => \App\Support\Site::setting('site_name', 'Aarem Online Educational Academy'),
                'url' => url('/'),
            ],
            'offers' => $course->price !== null ? [
                '@type' => 'Offer',
                'price' => (string) ($course->discount_price ?? $course->price),
                'priceCurrency' => 'NPR',
                'availability' => 'https://schema.org/InStock',
                'url' => route('courses.show', $course->slug),
            ] : null,
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($courseLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush
@section('content')
<section class="border-b border-line bg-white">
    <div class="wrap grid items-center gap-10 py-12 lg:grid-cols-2">
        <div>
            <p class="flex flex-wrap gap-1.5">
                @if ($course->program_label)<span class="chip bg-primary-light/60 text-primary-dark">{{ $course->program_label }}</span>@endif
                @if ($course->semester)<span class="chip bg-primary-light/60 text-primary-dark">{{ $course->semester->name }}</span>@endif
                <span class="chip bg-accent/15 text-heading">{{ $course->type_label }}</span>
                @if ($course->subject)<span class="chip bg-canvas text-muted">{{ $course->subject->name }}</span>@endif
                @if ($course->academicLevel)<span class="chip bg-canvas text-muted">{{ $course->academicLevel->name }}</span>@endif
            </p>
            <h1 class="h-section mt-4">{{ $course->title }}</h1>
            @if ($course->subtitle)
                <p class="lead mt-3 text-muted">{{ $course->subtitle }}</p>
            @endif
            <p class="lead mt-4 text-muted">{{ $course->description }}</p>
            <dl class="mt-6 grid gap-3 text-[15px] sm:grid-cols-2">
                <div class="card p-4"><dt class="caption font-semibold uppercase tracking-wide text-muted">Teacher</dt>
                    <dd class="mt-1 font-semibold text-heading">
                        @forelse ($course->teachers as $teacher)
                            <a href="{{ route('teachers.show', $teacher->slug) }}" class="hover:text-primary">{{ $teacher->name }}</a>@if (! $loop->last), @endif
                        @empty
                            Teacher to be announced
                        @endforelse
                    </dd></div>
                <div class="card p-4"><dt class="caption font-semibold uppercase tracking-wide text-muted">Price</dt>
                    <dd class="mt-1 font-semibold text-heading">
                        {{ $course->price_label }}
                        @if ($course->discount_price && $course->price && (float) $course->discount_price < (float) $course->price)
                            <span class="caption font-medium text-muted line-through">NPR {{ number_format((float) $course->price) }}</span>
                        @endif
                    </dd></div>
                <div class="card p-4"><dt class="caption font-semibold uppercase tracking-wide text-muted">Lessons</dt>
                    <dd class="mt-1 font-semibold text-heading">{{ $course->lessons_count ? $course->lessons_count.' lessons' : 'Lessons: to be announced' }}</dd></div>
                <div class="card p-4"><dt class="caption font-semibold uppercase tracking-wide text-muted">Duration</dt>
                    <dd class="mt-1 font-semibold text-heading">{{ $course->duration_text ?: 'Duration: to be announced' }}</dd></div>
            </dl>
            <div class="mt-7 flex flex-wrap items-center gap-3">
                <x-enrol-button :course="$course" />
                <button type="button" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark"
                        @click="$dispatch('open-enquiry', { title: @js('Enquire: '.$course->title), type: 'course', courseId: {{ $course->id }}, subject: @js('Course enquiry: '.$course->title) })">Enquire About This Course</button>
                <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I want to enquire about the course: '.$course->title) }}"
                   target="_blank" rel="noopener"
                   class="btn rounded-xl border border-line bg-white px-5 py-3 text-heading hover:border-primary hover:text-primary">Enquire on WhatsApp</a>
                <x-buttons :href="route('courses.index')" variant="outline">All Courses</x-buttons>
            </div>
        </div>
        <img loading="lazy" src="{{ \App\Support\Media::url($course->thumbnail, 'images/hero-teacher.svg') }}" alt="{{ $course->title }} course thumbnail"
             width="880" height="560" class="w-full rounded-3xl border border-line shadow-xl">
    </div>
</section>
<section class="section">
    <div class="wrap grid gap-10 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <h2 class="h-sub">What this course will cover</h2>
            @if ($course->chapters->isNotEmpty())
                <div class="mt-5 space-y-4">
                    @foreach ($course->chapters as $chapter)
                        <div class="card p-5">
                            <h3 class="h-card">{{ $chapter->title }}</h3>
                            @if ($chapter->description)
                                <p class="mt-1.5 text-[15px] text-muted">{{ $chapter->description }}</p>
                            @endif
                            @if ($chapter->lessons->isNotEmpty())
                                <ul class="mt-4 space-y-2.5">
                                    @foreach ($chapter->lessons as $lesson)
                                        <li class="flex flex-wrap items-center gap-2 text-[15px] font-medium text-heading">
                                            <span class="text-success" aria-hidden="true">{{ $lesson->is_free_preview ? '▶️' : '🔒' }}</span>
                                            @if ($lesson->is_free_preview)
                                                <a href="{{ route('learn.show', [$course, $lesson]) }}" class="text-primary underline">{{ $lesson->title }}</a>
                                            @else
                                                {{ $lesson->title }}
                                            @endif
                                            @if ($lesson->duration_minutes)
                                                <span class="caption text-muted">({{ $lesson->duration_minutes }} min)</span>
                                            @endif
                                            @if ($lesson->is_free_preview)
                                                <span class="chip bg-success/10 text-success">Free preview</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
                <p class="caption mt-4 text-muted">Free preview lessons are open to everyone. All other lesson videos and notes open for enrolled students.</p>
            @else
                <p class="mt-3 text-muted">The chapter-wise syllabus for this course will be published soon. Send an enquiry for details.</p>
                <ul class="mt-5 space-y-3">
                    @foreach (['Chapter-wise structured lessons', 'Live doubt-clearing sessions (where applicable)', 'Recorded lessons for revision', 'Study material and old question solutions'] as $point)
                        <li class="card flex items-center gap-3 px-5 py-4 text-[15px] font-medium text-heading">
                            <span class="text-success" aria-hidden="true">✓</span> {{ $point }}
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($course->liveClasses->isNotEmpty())
                <h2 class="h-sub mt-12">Upcoming Live Classes</h2>
                <div class="mt-5 grid gap-4">
                    @foreach ($course->liveClasses as $liveClass)
                        <article class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <h3 class="h-card">{{ $liveClass->title }}</h3>
                                <p class="caption mt-1 text-muted">{{ $liveClass->topic ?: 'Topic to be announced' }} · {{ $liveClass->teacher?->name ?? 'Teacher to be announced' }}</p>
                                <p class="caption mt-1 font-semibold text-primary">{{ $liveClass->schedule_label }}</p>
                            </div>
                            <button type="button" class="btn shrink-0 rounded-lg border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary"
                                    @click="$dispatch('open-enquiry', { title: @js('Notify Me: '.$liveClass->title), type: 'notify', liveClassId: {{ $liveClass->id }}, subject: @js('Notify me: '.$liveClass->title) })">Notify Me</button>
                        </article>
                    @endforeach
                </div>
                <p class="caption mt-3 text-muted">Joining links are shared with enrolled students only.</p>
            @endif
        </div>
        <aside class="card h-fit p-6">
            <h2 class="h-card">Need guidance?</h2>
            <p class="mt-2 text-[15px] text-muted">Not sure if this course is right for your program and semester? Message us and we will help you choose.</p>
            <button type="button" class="btn mt-5 w-full rounded-xl bg-accent px-5 py-3 text-heading"
                    @click="$dispatch('open-enquiry', { title: 'Course Guidance', type: 'course', courseId: {{ $course->id }}, subject: @js('Course guidance: '.$course->title) })">Ask for Guidance</button>
            <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I need guidance about the course: '.$course->title) }}"
               target="_blank" rel="noopener"
               class="btn mt-3 block w-full rounded-xl border border-line bg-white px-5 py-3 text-center text-heading hover:border-primary hover:text-primary">Ask on WhatsApp</a>
        </aside>
    </div>
    @if ($related->isNotEmpty())
        <div class="wrap mt-16">
            <x-section-heading align="left" title="Related Courses" />
            <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($related as $rel)<x-course-card :course="$rel" />@endforeach
            </div>
        </div>
    @endif
    {{-- Sticky mobile CTA --}}
    <style>@media (max-width:1023px){.whatsapp-float{bottom:calc(6.25rem + env(safe-area-inset-bottom)) !important}}</style>
    <div class="mobile-cta fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white/95 p-3 backdrop-blur lg:hidden" style="padding-bottom: calc(.75rem + env(safe-area-inset-bottom))">
        <div class="flex gap-2">
            <button type="button" class="btn flex-1 rounded-xl bg-primary px-4 py-3 text-white"
                    @click="$dispatch('open-enquiry', { title: @js('Enquire: '.$course->title), type: 'course', courseId: {{ $course->id }}, subject: @js('Course enquiry: '.$course->title) } })">Enquire Now</button>
            <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I want to enquire about the course: '.$course->title) }}"
               target="_blank" rel="noopener" class="btn flex-1 rounded-xl bg-success px-4 py-3 text-center text-white">WhatsApp</a>
        </div>
    </div>
    <div class="h-20 lg:hidden" aria-hidden="true"></div>
</section>
@endsection

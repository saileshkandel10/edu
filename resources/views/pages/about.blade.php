@extends('layouts.app')
@section('title', 'About Us — Aarem')
@section('content')
<x-page-hero eyebrow="About Aarem" title="Aarem Online Educational Academy"
    desc="Aarem Online Educational Academy is committed to providing quality online education through conceptual teaching, practical examples and examination-focused learning for Class 8–12 (SEE & +2), Bachelor and Master level students in Nepal." />
<section class="section !pt-10">
    <div class="wrap grid gap-12 lg:grid-cols-2">
        <div>
            <h2 class="h-sub">Learn Smart. Achieve More.</h2>
            <p class="mt-4 text-muted">
                Aarem provides online tuition for Class 8, 9, 10 (SEE), 11 and 12 (+2) students,
                and for BBA, BBM, BIM, BBS, MBA and MBS students of Tribhuvan University,
                Purbanchal University and Pokhara University: study material, online tuition
                class till board exam, course book support, and "Old is Gold" past question
                papers with solutions. Bachelor and Master classes are taught by Mr. Ram Khadka, Finance &amp;
                Account Lecturer and author of "Fundamentals of Financial Derivatives &amp; Risk
                Management" (2025). Your Success is My Mission.
            </p>
            <p class="mt-4 text-muted" lang="ne">
                हाम्रो उद्देश्य नेपालका हरेक विद्यार्थीलाई गुणस्तरीय शिक्षा, स्पष्ट व्याख्या र सही मार्गदर्शन उपलब्ध गराउनु हो।
            </p>
            <div class="mt-7 flex flex-wrap gap-3">
                <x-buttons :href="route('courses.index')">Explore Courses</x-buttons>
                <x-buttons :href="route('contact')" variant="outline">Contact Us</x-buttons>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($levels as $level)
                <a href="{{ route('levels.show', $level->slug) }}" class="card card-hover block p-5">
                    <p class="caption font-bold uppercase tracking-wide text-primary">{{ $level->range_label }}</p>
                    <h3 class="h-card mt-1">{{ $level->name }}</h3>
                    <p class="mt-2 text-[15px] text-muted">{{ $level->description }}</p>
                </a>
            @endforeach
            @foreach ($programs as $program)
                <a href="{{ route('programs.show', $program->slug) }}" class="card card-hover block p-5">
                    <p class="caption font-bold uppercase tracking-wide text-primary">{{ $program->academicLevel?->name }}</p>
                    <h3 class="h-card mt-1">{{ $program->name }} Online Tuition</h3>
                    <p class="mt-2 text-[15px] text-muted">{{ $program->description }}</p>
                </a>
            @endforeach
        </div>
    </div>
    <div class="wrap mt-16">
        <x-section-heading title="Why Learn With Aarem Online Educational Academy?" />
        <x-why-grid />
    </div>
</section>
@endsection

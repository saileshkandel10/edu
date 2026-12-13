@extends('layouts.app')
@section('title', 'Our Teachers — Aarem')
@section('content')
<x-page-hero eyebrow="Teachers" title="Meet Our Teachers"
    desc="Meet the lecturer behind Aarem Online Educational Academy courses for Class 8–12 (SEE & +2), Bachelor and Master level students." />
<section class="section !pt-10">
    <div class="wrap">
        @if ($teachers->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($teachers as $teacher)<x-teacher-card :teacher="$teacher" />@endforeach
            </div>
        @else
            <x-empty-state title="Teacher profiles coming soon" desc="Our teacher profiles will be published here shortly." />
        @endif
    </div>
</section>
@endsection

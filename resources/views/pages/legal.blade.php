@extends('layouts.app')
@section('title', $title . ' — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-3xl">
        <h1 class="h-section">{{ $title }}</h1>
        <p class="caption mt-3 text-muted">Placeholder — final legal text will be published before launch.</p>
        <div class="mt-8 space-y-4 text-muted">
            <p>This page is a placeholder for the Aarem {{ strtolower($title) }}. The complete, legally reviewed text will be added before public launch and student enrolment opens.</p>
            <p>For questions, please contact Aarem through the <a class="font-semibold text-primary" href="{{ route('contact') }}">contact page</a>.</p>
        </div>
    </div>
</section>
@endsection

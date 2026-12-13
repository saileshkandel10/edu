@extends('layouts.app')
@section('title', 'Blog & Study Guides — Aarem')
@section('content')
<x-page-hero eyebrow="Blog" title="Learn Beyond Your Classroom"
    desc="Admissions announcements, exam preparation guidance and learning advice for Class 8–12 (SEE & +2), Bachelor and Master students." />
<section class="section !pt-10">
    <div class="wrap">
        @if ($articles->isNotEmpty())
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($articles as $article)<x-article-card :article="$article" />@endforeach
            </div>
            {{ $articles->links() }}
        @else
            <x-empty-state title="Articles coming soon" desc="Study guides and preparation tips will be published here." />
        @endif
    </div>
</section>
@endsection

@extends('layouts.app')
@section('title', $article->title . ' — Aarem Blog')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($article->excerpt ?: $article->body)), 155))
@section('og_type', 'article')
@section('og_image', \App\Support\Media::url($article->image, 'images/live-class.svg'))
@section('content')
<article class="section">
    <div class="wrap max-w-3xl">
        <p class="caption font-semibold uppercase tracking-wide text-primary">
            {{ $article->category }} · {{ $article->date_label }}
            @if ($article->author_name) · {{ $article->author_name }} @endif
        </p>
        <h1 class="h-section mt-3">{{ $article->title }}</h1>
        @if ($article->excerpt)
            <p class="lead mt-4 text-muted">{{ $article->excerpt }}</p>
        @endif
        <img loading="lazy" src="{{ \App\Support\Media::url($article->image, 'images/live-class.svg') }}" alt="{{ $article->title }} illustration"
             width="960" height="540" class="mt-8 w-full rounded-3xl border border-line">
        <div class="mt-8 space-y-4 whitespace-pre-line text-ink">{{ $article->body }}</div>
        <div class="mt-10"><x-buttons :href="route('blog.index')" variant="outline">← All Articles</x-buttons></div>
    </div>
    @if ($related->isNotEmpty())
        <div class="wrap mt-16">
            <x-section-heading align="left" title="More Articles" />
            <div class="mt-8 grid gap-5 md:grid-cols-3">
                @foreach ($related as $rel)<x-article-card :article="$rel" />@endforeach
            </div>
        </div>
    @endif
</article>
@endsection

@extends('layouts.app')
@section('title', 'Recording: '.$liveClass->title.' — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap">
        <p class="caption text-muted">
            <a href="{{ route('live-classes.index') }}" class="font-semibold text-primary underline">← Live Classes</a>
            @if ($liveClass->course) · {{ $liveClass->course->title }} @endif
        </p>
        <h1 class="h-section mt-3">{{ $liveClass->title }}</h1>
        <p class="caption mt-2 text-muted">
            Class recording · {{ $liveClass->schedule_label }}
            @if ($liveClass->teacher) · {{ $liveClass->teacher->name }} @endif
            · Enrolled students only
        </p>

        <div class="mt-5 overflow-hidden rounded-2xl bg-navy shadow">
            <div class="aspect-video w-full">
                @if (! $embed)
                    <div class="flex h-full flex-col items-center justify-center gap-4 p-8 text-center text-white/80">
                        <p>The recording is hosted on an external player.</p>
                        <a href="{{ $liveClass->recording_url }}" target="_blank" rel="noopener noreferrer"
                           class="btn rounded-xl bg-primary px-5 py-3 text-white hover:brightness-95">▶ Open Recording</a>
                    </div>
                @elseif ($embed['provider'] === 'mp4')
                    <video class="h-full w-full" controls preload="metadata">
                        <source src="{{ $embed['mp4_url'] }}" type="video/mp4">
                    </video>
                @else
                    <iframe class="h-full w-full" src="{{ $embed['embed_url'] }}"
                            title="Recording: {{ $liveClass->title }}" loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                            allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

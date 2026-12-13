@extends('layouts.admin')
@section('title', 'Curriculum — '.$course->title)
@section('content')
<p class="caption"><a href="{{ route('admin.curriculum.index') }}" class="font-semibold text-primary underline">← Curriculum</a></p>
<div class="mt-2 flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-heading text-2xl font-bold text-heading">{{ $course->title }}</h1>
    <div class="flex gap-2">
        <a href="{{ route('admin.chapters.create') }}" class="btn rounded-xl bg-primary px-4 py-2 text-white hover:brightness-95">+ Chapter</a>
        <a href="{{ route('admin.lessons.create') }}" class="btn rounded-xl border border-line bg-white px-4 py-2 text-heading hover:border-primary hover:text-primary">+ Lesson</a>
        <a href="{{ route('admin.curriculum.progress', $course) }}" class="btn rounded-xl border border-line bg-white px-4 py-2 text-heading hover:border-primary hover:text-primary">Student progress</a>
    </div>
</div>
<p class="caption mt-1 text-muted">Video URL: paste a YouTube <em>unlisted</em> link, Vimeo, Bunny Stream embed, or MP4 URL. Enrolled students only (free-preview lessons are open to everyone).</p>

@forelse ($course->chapters as $chapter)
    <section class="mt-6 rounded-2xl border border-line bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="h-card flex-1">{{ $chapter->title }}
                <span class="chip {{ $chapter->status === 'published' ? 'bg-success/10 text-success' : 'bg-accent/15 text-heading' }}">{{ ucfirst($chapter->status) }}</span>
            </h2>
            @foreach (['up' => '↑', 'down' => '↓'] as $dir => $arrow)
                <form method="POST" action="{{ route('admin.curriculum.reorder', ['chapter', $chapter->id]) }}">
                    @csrf <input type="hidden" name="direction" value="{{ $dir }}">
                    <button class="rounded-lg border border-line px-2.5 py-1.5 text-heading hover:border-primary" title="Move chapter {{ $dir }}">{{ $arrow }}</button>
                </form>
            @endforeach
            <a href="{{ route('admin.chapters.edit', $chapter) }}" class="caption font-semibold text-primary underline">Edit chapter</a>
        </div>

        <ul class="mt-4 divide-y divide-line">
            @forelse ($chapter->lessons as $lesson)
                <li class="flex flex-wrap items-center gap-2 py-2.5">
                    <span aria-hidden="true">▶️</span>
                    <span class="flex-1 font-medium text-heading">{{ $lesson->title }}
                        @if ($lesson->is_free_preview)<span class="chip bg-success/10 text-success">Free preview</span>@endif
                        @if ($lesson->status !== 'published')<span class="chip bg-accent/15 text-heading">{{ ucfirst($lesson->status) }}</span>@endif
                        @unless ($lesson->video_url)<span class="chip bg-red-50 text-red-700">No video URL</span>@endunless
                    </span>
                    @if ($lesson->duration_minutes)<span class="caption text-muted">{{ $lesson->duration_minutes }} min</span>@endif
                    @foreach (['up' => '↑', 'down' => '↓'] as $dir => $arrow)
                        <form method="POST" action="{{ route('admin.curriculum.reorder', ['lesson', $lesson->id]) }}">
                            @csrf <input type="hidden" name="direction" value="{{ $dir }}">
                            <button class="rounded-lg border border-line px-2.5 py-1 text-heading hover:border-primary" title="Move lesson {{ $dir }}">{{ $arrow }}</button>
                        </form>
                    @endforeach
                    <a href="{{ route('learn.show', [$course, $lesson]) }}" target="_blank" rel="noopener" class="caption font-semibold text-primary underline">Preview</a>
                    <a href="{{ route('admin.lessons.edit', $lesson) }}" class="caption font-semibold text-primary underline">Edit</a>
                </li>
            @empty
                <li class="py-3 text-muted">No lessons in this chapter yet.</li>
            @endforelse
        </ul>

        <details class="mt-4 rounded-xl bg-canvas p-4">
            <summary class="cursor-pointer font-semibold text-heading">Bulk add lessons to this chapter</summary>
            <form method="POST" action="{{ route('admin.curriculum.bulk-lessons', $chapter) }}" class="mt-3">
                @csrf
                <label class="caption font-semibold text-muted" for="bulk-{{ $chapter->id }}">One lesson per line: <code>Title | https://youtube.com/watch?v=…</code> (URL optional)</label>
                <textarea id="bulk-{{ $chapter->id }}" name="bulk" rows="5" required
                          class="mt-1.5 w-full rounded-xl border border-line bg-white px-3 py-2.5"
                          placeholder="Lecture 1: Introduction | https://www.youtube.com/watch?v=xxxxxxxxxxx"></textarea>
                <label class="mt-2 flex items-center gap-2 text-[15px] text-heading">
                    <input type="checkbox" name="is_free_preview" value="1" class="h-4 w-4 rounded border-line"> Mark all as free preview
                </label>
                <button class="btn mt-3 rounded-xl bg-primary px-4 py-2 text-white hover:brightness-95">Add lessons</button>
            </form>
        </details>
    </section>
@empty
    <p class="mt-6 rounded-2xl border border-line bg-white p-6 text-muted">No chapters yet. Add a chapter first, then lessons inside it.</p>
@endforelse
@endsection

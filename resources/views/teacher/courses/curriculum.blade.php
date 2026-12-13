@extends('layouts.teacher')
@section('title', 'Curriculum · '.$course->title)
@section('heading', 'Curriculum')
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="font-heading text-xl font-bold">{{ $course->title }}</h2>
            <p class="caption text-muted">Chapters and lessons for enrolled students. Video URLs and notes PDFs stay private; free-preview lessons are open to everyone.</p>
        </div>
        <a href="{{ route('teacher.courses.edit', $course) }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 hover:border-primary hover:text-primary">Edit details</a>
        <a href="{{ route('teacher.students.course', $course) }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 hover:border-primary hover:text-primary">Student progress</a>
    </div>

    <form method="POST" action="{{ route('teacher.chapters.store', $course) }}" class="card mb-6 p-5">
        @csrf
        <h3 class="font-heading font-bold">Add chapter</h3>
        <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_auto]">
            <input name="title" type="text" required placeholder="Chapter title" class="input" aria-label="Chapter title">
            <button type="submit" class="btn rounded-xl bg-primary px-5 py-2.5 text-white hover:bg-primary-dark">Add chapter</button>
        </div>
        <input name="description" type="text" placeholder="Chapter description (optional)" class="input mt-3" aria-label="Chapter description">
    </form>

    <div class="space-y-5">
        @forelse ($course->chapters as $chapter)
            <section class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-heading text-lg font-bold">{{ $chapter->title }}</h3>
                    <span class="chip bg-canvas text-muted">{{ ucfirst($chapter->status) }}</span>
                    <span class="caption text-muted">{{ $chapter->lessons->count() }} lesson(s)</span>
                    <div class="ml-auto flex gap-1">
                        <form method="POST" action="{{ route('teacher.curriculum.reorder', ['chapter', $chapter->id]) }}">@csrf<input type="hidden" name="direction" value="up"><button class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold" aria-label="Move chapter up">↑</button></form>
                        <form method="POST" action="{{ route('teacher.curriculum.reorder', ['chapter', $chapter->id]) }}">@csrf<input type="hidden" name="direction" value="down"><button class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold" aria-label="Move chapter down">↓</button></form>
                    </div>
                </div>
                @if ($chapter->description)<p class="caption mt-1 text-muted">{{ $chapter->description }}</p>@endif

                <details class="mt-3">
                    <summary class="caption cursor-pointer font-semibold text-primary">Edit chapter</summary>
                    <form method="POST" action="{{ route('teacher.chapters.update', $chapter) }}" class="mt-3 grid gap-3 sm:grid-cols-3">
                        @csrf @method('PATCH')
                        <input name="title" type="text" required value="{{ $chapter->title }}" class="input" aria-label="Chapter title">
                        <input name="description" type="text" value="{{ $chapter->description }}" placeholder="Description" class="input" aria-label="Chapter description">
                        <select name="status" class="input" aria-label="Chapter status">
                            <option value="published" @selected($chapter->status === 'published')>Published</option>
                            <option value="draft" @selected($chapter->status === 'draft')>Draft</option>
                        </select>
                        <button type="submit" class="btn rounded-xl bg-navy px-4 py-2.5 text-white">Save chapter</button>
                    </form>
                    <form method="POST" action="{{ route('teacher.chapters.destroy', $chapter) }}" class="mt-3"
                          onsubmit="return confirm('Delete this chapter and all its lessons?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="caption font-semibold text-red-600 underline">Delete chapter</button>
                    </form>
                </details>

                <ul class="mt-4 space-y-3">
                    @forelse ($chapter->lessons as $lesson)
                        <li class="rounded-xl border border-line px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="min-w-0 flex-1 font-semibold">{{ $lesson->title }}
                                    @if ($lesson->is_free_preview)<span class="chip bg-success/10 text-success">Free preview</span>@endif
                                    @if (! $lesson->video_url)<span class="chip bg-accent/15 text-heading">No video yet</span>@endif
                                    <span class="caption font-medium text-muted">{{ ucfirst($lesson->status) }}@if ($lesson->duration_minutes) · {{ $lesson->duration_minutes }} min @endif</span>
                                </p>
                                <form method="POST" action="{{ route('teacher.curriculum.reorder', ['lesson', $lesson->id]) }}">@csrf<input type="hidden" name="direction" value="up"><button class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold" aria-label="Move lesson up">↑</button></form>
                                <form method="POST" action="{{ route('teacher.curriculum.reorder', ['lesson', $lesson->id]) }}">@csrf<input type="hidden" name="direction" value="down"><button class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold" aria-label="Move lesson down">↓</button></form>
                                <a href="{{ route('learn.show', [$course->slug, $lesson->id]) }}" class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold hover:border-primary hover:text-primary">Preview</a>
                            </div>
                            <details class="mt-2">
                                <summary class="caption cursor-pointer font-semibold text-primary">Edit lesson</summary>
                                <form method="POST" enctype="multipart/form-data" action="{{ route('teacher.lessons.update', $lesson) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                                    @csrf @method('PATCH')
                                    <input name="title" type="text" required value="{{ $lesson->title }}" class="input" aria-label="Lesson title">
                                    <input name="video_url" type="url" value="{{ $lesson->video_url }}" placeholder="Video URL — YouTube unlisted / Vimeo / Bunny / MP4" class="input" aria-label="Video URL">
                                    <textarea name="description" rows="2" placeholder="Description" class="input sm:col-span-2" aria-label="Lesson description">{{ $lesson->description }}</textarea>
                                    <input name="duration_minutes" type="number" min="0" value="{{ $lesson->duration_minutes }}" placeholder="Duration (minutes)" class="input" aria-label="Duration minutes">
                                    <select name="status" class="input" aria-label="Lesson status">
                                        @foreach (['published', 'draft', 'archived'] as $status)
                                            <option value="{{ $status }}" @selected($lesson->status === $status)>{{ ucfirst($status) }}</option>
                                        @endforeach
                                    </select>
                                    <label class="flex items-center gap-2 text-sm font-medium">
                                        <input type="checkbox" name="is_free_preview" value="1" @checked($lesson->is_free_preview) class="h-4 w-4 rounded border-line text-primary">
                                        Free preview (anyone can watch)
                                    </label>
                                    <div>
                                        <input name="notes" type="file" accept="application/pdf" class="input" aria-label="Notes PDF">
                                        <p class="caption mt-1 text-muted">Notes PDF (private, enrolled only). @if ($lesson->notes_path) Current notes uploaded. @endif</p>
                                    </div>
                                    <button type="submit" class="btn rounded-xl bg-navy px-4 py-2.5 text-white sm:col-span-2">Save lesson</button>
                                </form>
                                <form method="POST" action="{{ route('teacher.lessons.destroy', $lesson) }}" class="mt-2"
                                      onsubmit="return confirm('Delete this lesson?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="caption font-semibold text-red-600 underline">Delete lesson</button>
                                </form>
                            </details>
                        </li>
                    @empty
                        <li class="text-sm text-muted">No lessons yet — add one below or bulk-add.</li>
                    @endforelse
                </ul>

                <details class="mt-4 rounded-xl border border-dashed border-line p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-primary">+ Add lesson</summary>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('teacher.lessons.store', $chapter) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                        @csrf
                        <input name="title" type="text" required placeholder="Lesson title" class="input" aria-label="Lesson title">
                        <input name="video_url" type="url" placeholder="Video URL — YouTube unlisted / Vimeo / Bunny / MP4" class="input" aria-label="Video URL">
                        <textarea name="description" rows="2" placeholder="Description" class="input sm:col-span-2" aria-label="Lesson description"></textarea>
                        <input name="duration_minutes" type="number" min="0" placeholder="Duration (minutes)" class="input" aria-label="Duration minutes">
                        <select name="status" class="input" aria-label="Lesson status">
                            <option value="published">Published</option><option value="draft">Draft</option><option value="archived">Archived</option>
                        </select>
                        <label class="flex items-center gap-2 text-sm font-medium">
                            <input type="checkbox" name="is_free_preview" value="1" class="h-4 w-4 rounded border-line text-primary"> Free preview
                        </label>
                        <input name="notes" type="file" accept="application/pdf" class="input" aria-label="Notes PDF">
                        <button type="submit" class="btn rounded-xl bg-primary px-4 py-2.5 text-white sm:col-span-2">Add lesson</button>
                    </form>
                    <form method="POST" action="{{ route('teacher.lessons.bulk', $chapter) }}" class="mt-5 border-t border-line pt-4">
                        @csrf
                        <label class="label" for="bulk-{{ $chapter->id }}">Bulk add — one per line: Title | Video URL</label>
                        <textarea id="bulk-{{ $chapter->id }}" name="bulk" rows="4" class="input" placeholder="Introduction | https://www.youtube.com/watch?v=..."></textarea>
                        <label class="mt-2 flex items-center gap-2 text-sm font-medium">
                            <input type="checkbox" name="is_free_preview" value="1" class="h-4 w-4 rounded border-line text-primary"> All free preview
                        </label>
                        <button type="submit" class="btn mt-3 rounded-xl bg-navy px-4 py-2.5 text-white">Bulk add lessons</button>
                    </form>
                </details>
            </section>
        @empty
            <div class="card p-8 text-center text-muted">No chapters yet. Add your first chapter above.</div>
        @endforelse
    </div>
@endsection

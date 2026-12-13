@extends('layouts.teacher')
@section('title', 'Edit Course')
@section('heading', 'Edit Course Details')
@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ route('teacher.courses.update', $course) }}" class="card mx-auto max-w-3xl p-6 sm:p-8">
        @csrf @method('PATCH')
        <h2 class="font-heading text-xl font-bold">{{ $course->title }}</h2>
        <p class="caption mt-1 text-muted">Price ({{ $course->price_label }}), publish status and program mapping are managed by the academy admin.</p>
        <div class="mt-6 grid gap-5">
            <div>
                <label for="subtitle" class="label">Subtitle</label>
                <input id="subtitle" name="subtitle" type="text" value="{{ old('subtitle', $course->subtitle) }}" class="input">
            </div>
            <div>
                <label for="description" class="label">Description / learning outcomes</label>
                <textarea id="description" name="description" rows="8" class="input">{{ old('description', $course->description) }}</textarea>
            </div>
            <div>
                <label for="duration_text" class="label">Duration text (e.g. “Till board exam”)</label>
                <input id="duration_text" name="duration_text" type="text" value="{{ old('duration_text', $course->duration_text) }}" class="input">
            </div>
            <div>
                <label for="thumbnail" class="label">Thumbnail image</label>
                @if ($course->thumbnail)
                    <img src="{{ str_starts_with($course->thumbnail, 'images/') ? asset($course->thumbnail) : asset('storage/'.$course->thumbnail) }}" alt="Current thumbnail" class="mb-2 h-24 w-40 rounded-xl border border-line object-cover">
                @endif
                <input id="thumbnail" name="thumbnail" type="file" accept="image/*" class="input">
                <p class="caption mt-1 text-muted">Image, max 4 MB. Leave empty to keep the current thumbnail.</p>
            </div>
        </div>
        <div class="mt-8 flex flex-wrap gap-3">
            <button type="submit" class="btn rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">Save changes</button>
            <a href="{{ route('teacher.courses.curriculum', $course) }}" class="btn rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">Curriculum</a>
            <a href="{{ route('teacher.courses.index') }}" class="btn rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">Back</a>
        </div>
    </form>
@endsection

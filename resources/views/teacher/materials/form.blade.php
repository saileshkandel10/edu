@extends('layouts.teacher')
@section('title', $material ? 'Edit Material' : 'New Material')
@section('heading', $material ? 'Edit Study Material' : 'New Study Material')
@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $material ? route('teacher.materials.update', $material) : route('teacher.materials.store') }}"
          class="card mx-auto max-w-3xl p-6 sm:p-8">
        @csrf @if ($material) @method('PATCH') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><label for="title" class="label">Title</label>
                <input id="title" name="title" type="text" required value="{{ old('title', $material?->title) }}" class="input"></div>
            <div><label for="category" class="label">Category</label>
                <select id="category" name="category" class="input">
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $material?->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
            <div><label for="course_id" class="label">Course (your courses)</label>
                <select id="course_id" name="course_id" class="input">
                    <option value="">— No course —</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((string) old('course_id', $material?->course_id) === (string) $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select></div>
            <div><label for="label" class="label">Label</label>
                <input id="label" name="label" type="text" value="{{ old('label', $material?->label) }}" class="input"></div>
            <div><label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    @foreach (['draft', 'published', 'archived'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $material?->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select></div>
            <div class="sm:col-span-2"><label for="description" class="label">Description</label>
                <textarea id="description" name="description" rows="3" class="input">{{ old('description', $material?->description) }}</textarea></div>
            <div><label for="file" class="label">PDF file</label>
                <input id="file" name="file" type="file" accept="application/pdf" class="input">
                <p class="caption mt-1 text-muted">PDF, max 20 MB.@if ($material?->file_path) Current: {{ $material->file_path }}@endif</p></div>
            <div><label for="external_url" class="label">External URL</label>
                <input id="external_url" name="external_url" type="url" value="{{ old('external_url', $material?->external_url) }}" class="input"></div>
            <label class="flex items-center gap-3 rounded-xl border border-line px-4 py-3 sm:col-span-2">
                <input type="checkbox" name="is_free" value="1" @checked(old('is_free', $material?->is_free)) class="h-5 w-5 rounded border-line text-primary">
                <span class="text-sm font-semibold">Free material (published + free = public download)</span>
            </label>
        </div>
        <div class="mt-8 flex flex-wrap gap-3">
            <button type="submit" class="btn rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">{{ $material ? 'Save changes' : 'Create material' }}</button>
            <a href="{{ route('teacher.materials.index') }}" class="btn rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">Cancel</a>
        </div>
    </form>
@endsection

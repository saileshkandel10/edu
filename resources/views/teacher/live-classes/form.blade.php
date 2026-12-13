@extends('layouts.teacher')
@section('title', $liveClass ? 'Edit Live Class' : 'Schedule Live Class')
@section('heading', $liveClass ? 'Edit Live Class' : 'Schedule Live Class')
@section('content')
    <form method="POST" action="{{ $liveClass ? route('teacher.live-classes.update', $liveClass) : route('teacher.live-classes.store') }}"
          class="card mx-auto max-w-3xl p-6 sm:p-8">
        @csrf @if ($liveClass) @method('PATCH') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><label for="title" class="label">Title</label>
                <input id="title" name="title" type="text" required value="{{ old('title', $liveClass?->title) }}" class="input"></div>
            <div><label for="topic" class="label">Topic</label>
                <input id="topic" name="topic" type="text" value="{{ old('topic', $liveClass?->topic) }}" class="input"></div>
            <div><label for="course_id" class="label">Course (your courses)</label>
                <select id="course_id" name="course_id" class="input">
                    <option value="">— No course —</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((string) old('course_id', $liveClass?->course_id) === (string) $course->id)>{{ $course->title }}</option>
                    @endforeach
                </select>
                <p class="caption mt-1 text-muted">Only students enrolled in this course can join.</p></div>
            <div><label for="starts_at" class="label">Date &amp; time, Nepal time</label>
                <input id="starts_at" name="starts_at" type="datetime-local"
                       value="{{ old('starts_at', $liveClass?->starts_at?->copy()->timezone('Asia/Kathmandu')->format('Y-m-d\TH:i')) }}" class="input">
                <p class="caption mt-1 text-muted">Blank = schedule to be announced. Join opens 15 minutes before start.</p></div>
            <div><label for="duration_minutes" class="label">Duration (minutes)</label>
                <input id="duration_minutes" name="duration_minutes" type="number" min="5" max="600" value="{{ old('duration_minutes', $liveClass?->duration_minutes ?? 60) }}" class="input"></div>
            <div><label for="platform" class="label">Platform</label>
                <select id="platform" name="platform" class="input">
                    <option value="">Auto-detect from meeting link</option>
                    @foreach (\App\Models\LiveClass::PLATFORMS as $value => $label)
                        <option value="{{ $value }}" @selected(old('platform', $liveClass?->platform) === $value)>{{ $label }}</option>
                    @endforeach
                </select></div>
            <div><label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    @foreach (['scheduled', 'draft', 'completed', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $liveClass?->status ?? 'scheduled') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select></div>
            <div class="sm:col-span-2"><label for="meeting_link" class="label">Meeting link (private — Zoom / Google Meet)</label>
                <input id="meeting_link" name="meeting_link" type="url" value="{{ old('meeting_link', $liveClass?->meeting_link) }}" class="input" placeholder="https://us02web.zoom.us/j/... or https://meet.google.com/...">
                <p class="caption mt-1 text-muted">Never shown publicly or in page source. Enrolled students reach it only through the Join button.</p></div>
            <div class="sm:col-span-2"><label for="recording_url" class="label">Recording URL (after class, private)</label>
                <input id="recording_url" name="recording_url" type="url" value="{{ old('recording_url', $liveClass?->recording_url) }}" class="input" placeholder="YouTube unlisted / Vimeo / Bunny / MP4">
                <label class="mt-2 flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" name="recording_available" value="1" @checked(old('recording_available', $liveClass?->recording_available)) class="h-4 w-4 rounded border-line text-primary">
                    Recording available to enrolled students
                </label></div>
        </div>
        <div class="mt-8 flex flex-wrap gap-3">
            <button type="submit" class="btn rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">{{ $liveClass ? 'Save changes' : 'Schedule class' }}</button>
            <a href="{{ route('teacher.live-classes.index') }}" class="btn rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">Cancel</a>
        </div>
    </form>
@endsection

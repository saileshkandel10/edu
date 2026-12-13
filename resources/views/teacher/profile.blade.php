@extends('layouts.teacher')
@section('title', 'My Profile')
@section('heading', 'My Profile')
@section('content')
    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <form method="POST" enctype="multipart/form-data" action="{{ route('teacher.profile.update') }}" class="card p-6 sm:p-8">
            @csrf @method('PATCH')
            <h2 class="font-heading text-lg font-bold">Public teacher profile</h2>
            <p class="caption mt-1 text-muted">Shown on your public page. Login email: {{ $user->email }} (ask admin to change it).</p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div><label for="name" class="label">Name</label>
                    <input id="name" name="name" type="text" required value="{{ old('name', $teacher->name) }}" class="input"></div>
                <div><label for="phone" class="label">Phone / WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $teacher->phone) }}" class="input"></div>
                <div><label for="qualification" class="label">Qualification</label>
                    <input id="qualification" name="qualification" type="text" value="{{ old('qualification', $teacher->qualification) }}" class="input"></div>
                <div><label for="experience" class="label">Experience</label>
                    <input id="experience" name="experience" type="text" value="{{ old('experience', $teacher->experience) }}" class="input"></div>
                <div><label for="subjects_text" class="label">Subjects taught</label>
                    <input id="subjects_text" name="subjects_text" type="text" value="{{ old('subjects_text', $teacher->subjects_text) }}" class="input"></div>
                <div><label for="levels_text" class="label">Levels / programs taught</label>
                    <input id="levels_text" name="levels_text" type="text" value="{{ old('levels_text', $teacher->levels_text) }}" class="input"></div>
                <div class="sm:col-span-2"><label for="bio" class="label">Introduction / bio</label>
                    <textarea id="bio" name="bio" rows="5" class="input">{{ old('bio', $teacher->bio) }}</textarea></div>
                <div class="sm:col-span-2"><label for="philosophy" class="label">Teaching philosophy</label>
                    <textarea id="philosophy" name="philosophy" rows="3" class="input">{{ old('philosophy', $teacher->philosophy) }}</textarea></div>
                <div><label for="facebook_url" class="label">Facebook URL</label>
                    <input id="facebook_url" name="facebook_url" type="url" value="{{ old('facebook_url', $teacher->facebook_url) }}" class="input"></div>
                <div><label for="youtube_url" class="label">YouTube URL</label>
                    <input id="youtube_url" name="youtube_url" type="url" value="{{ old('youtube_url', $teacher->youtube_url) }}" class="input"></div>
                <div><label for="linkedin_url" class="label">LinkedIn URL</label>
                    <input id="linkedin_url" name="linkedin_url" type="url" value="{{ old('linkedin_url', $teacher->linkedin_url) }}" class="input"></div>
                <div><label for="website_url" class="label">Website URL</label>
                    <input id="website_url" name="website_url" type="url" value="{{ old('website_url', $teacher->website_url) }}" class="input"></div>
                <div class="sm:col-span-2"><label for="photo" class="label">Photo</label>
                    @if ($teacher->photo)
                        <img src="{{ str_starts_with($teacher->photo, 'images/') ? asset($teacher->photo) : asset('storage/'.$teacher->photo) }}" alt="Current photo" class="mb-2 h-24 w-24 rounded-xl border border-line object-cover">
                    @endif
                    <input id="photo" name="photo" type="file" accept="image/*" class="input">
                    <p class="caption mt-1 text-muted">Image, max 4 MB. Leave empty to keep the current photo.</p></div>
            </div>
            <button type="submit" class="btn mt-6 rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">Save profile</button>
            <a href="{{ route('teachers.show', $teacher->slug) }}" class="btn ml-2 rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">View public page</a>
        </form>

        <form method="POST" action="{{ route('teacher.profile.password') }}" class="card h-fit p-6 sm:p-8">
            @csrf @method('PATCH')
            <h2 class="font-heading text-lg font-bold">Change password</h2>
            <div class="mt-5 grid gap-4">
                <div><label for="current_password" class="label">Current password</label>
                    <input id="current_password" name="current_password" type="password" required class="input" autocomplete="current-password"></div>
                <div><label for="password" class="label">New password</label>
                    <input id="password" name="password" type="password" required class="input" autocomplete="new-password"></div>
                <div><label for="password_confirmation" class="label">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
            </div>
            <button type="submit" class="btn mt-6 rounded-xl bg-navy px-6 py-3 text-white">Change password</button>
        </form>
    </div>
@endsection

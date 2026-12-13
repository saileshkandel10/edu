@extends('layouts.admin')
@section('title', 'Teacher Login · '.$teacher->name)
@section('heading', 'Teacher Login')
@section('content')
    <div class="card mx-auto max-w-2xl p-6 sm:p-8">
        <h2 class="font-heading text-xl font-bold">{{ $teacher->name }}</h2>
        <p class="caption mt-1 text-muted">
            Revenue share: <strong>{{ $teacher->revenue_share_label }}</strong> (set in
            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="font-semibold text-primary underline">Edit teacher</a>) ·
            Courses: {{ $teacher->courses()->count() }}
        </p>

        @if ($teacher->user)
            <div class="mt-5 rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm">
                <p class="font-semibold text-success">Login linked</p>
                <p class="mt-1">{{ $teacher->user->name }} · {{ $teacher->user->email }} · role {{ $teacher->user->role }}</p>
                <p class="caption mt-1 text-muted">The teacher signs in at <strong>/login</strong> and lands on the Teacher Dashboard. Set a new password below to reset it.</p>
            </div>
        @else
            <div class="mt-5 rounded-xl border border-accent/40 bg-accent/10 px-4 py-3 text-sm">
                <p class="font-semibold">No login yet</p>
                <p class="caption mt-1 text-muted">Create one below and share the email + password with the teacher securely. They sign in at <strong>/login</strong>.</p>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.teachers.login.save', $teacher) }}" class="mt-6 grid gap-5">
            @csrf
            <div><label for="email" class="label">Login email</label>
                <input id="email" name="email" type="email" required value="{{ old('email', $teacher->user?->email ?? $teacher->email) }}" class="input"></div>
            <div><label for="password" class="label">{{ $teacher->user ? 'New password (blank = keep current)' : 'Password' }}</label>
                <input id="password" name="password" type="password" {{ $teacher->user ? '' : 'required' }} class="input" autocomplete="new-password">
                <p class="caption mt-1 text-muted">Minimum 8 characters. Never shown again after saving.</p></div>
            <div><label for="password_confirmation" class="label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" {{ $teacher->user ? '' : 'required' }} class="input" autocomplete="new-password"></div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">
                    {{ $teacher->user ? 'Update login' : 'Create teacher login' }}
                </button>
                <a href="{{ route('admin.teachers.index') }}" class="btn rounded-xl border border-line px-6 py-3 hover:border-primary hover:text-primary">Back to teachers</a>
            </div>
        </form>

        @if ($teacher->user)
            <form method="POST" action="{{ route('admin.teachers.login.unlink', $teacher) }}" class="mt-6 border-t border-line pt-5"
                  onsubmit="return confirm('Unlink this login from the teacher profile? The user account is kept.')">
                @csrf @method('DELETE')
                <button type="submit" class="caption font-semibold text-red-600 underline">Unlink login from this profile</button>
            </form>
        @endif
    </div>
@endsection

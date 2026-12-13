@extends('layouts.app')
@section('title', 'My Profile — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap max-w-2xl">
        <h1 class="h-section">My Profile</h1>
        <p class="mt-2 flex flex-wrap items-center gap-2 text-[15px] text-muted">
            {{ $user->email }}
            @if ($user->hasVerifiedEmail())
                <span class="chip bg-success/10 text-success">✓ Email verified</span>
            @else
                <a href="{{ route('verification.notice') }}" class="chip bg-accent/15 text-heading">Email not verified</a>
            @endif
        </p>

        <form class="card mt-6 space-y-4 p-6" method="POST" action="{{ route('profile.update') }}"
              x-data="{ program: '{{ old('program_id', $user->program_id) }}', maxSemester: 8, school: false,
                        programs: @js($programs->map(fn ($p) => ['id' => $p->id, 'max' => $p->isSchool() ? 0 : ($p->academicLevel?->slug === 'master' ? 4 : 8), 'school' => $p->isSchool()])->values()),
                        sync() { const p = this.programs.find(p => String(p.id) === String(this.program)); this.maxSemester = p ? p.max : 8; this.school = p ? p.school : false; } }"
              x-init="sync()">
            @csrf @method('PATCH')
            <h2 class="h-card">Student Details</h2>
            <div><label class="label" for="p-name">Full name</label>
                <input id="p-name" name="name" class="input" required autocomplete="name" value="{{ old('name', $user->name) }}">
                @error('name')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="p-phone">Phone / WhatsApp</label>
                    <input id="p-phone" name="phone" class="input" required autocomplete="tel" value="{{ old('phone', $user->phone) }}" placeholder="98XXXXXXXX">
                    @error('phone')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="p-program">Program</label>
                    <select id="p-program" name="program_id" class="input" required x-model="program" @change="sync()">
                        <option value="">Select program</option>
                        @foreach ($programs->groupBy(fn ($p) => $p->academicLevel?->name ?? 'Programs') as $levelName => $group)
                            <optgroup label="{{ $levelName }}">
                                @foreach ($group as $program)
                                    <option value="{{ $program->id }}" @selected(old('program_id', $user->program_id) == $program->id)>{{ $program->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('program_id')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2" x-show="!school" x-cloak>
                <div><label class="label" for="p-semester">Semester</label>
                    <select id="p-semester" name="semester_number" class="input" :required="!school" :disabled="school">
                        <option value="">Select semester</option>
                        @for ($i = 1; $i <= 8; $i++)
                            <option value="{{ $i }}" x-show="{{ $i }} <= maxSemester" @selected(old('semester_number', $user->semester_number) == $i)>{{ \App\Models\Semester::ordinalName($i) }}</option>
                        @endfor
                    </select>
                    @error('semester_number')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="p-university">University</label>
                    <select id="p-university" name="university" class="input" :required="!school" :disabled="school">
                        <option value="">Select university</option>
                        @foreach ($universities as $university)
                            <option value="{{ $university }}" @selected(old('university', $user->university) === $university)>{{ $university }}</option>
                        @endforeach
                    </select>
                    @error('university')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
            </div>
            <button type="submit" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Save Profile</button>
        </form>

        <form class="card mt-6 space-y-4 p-6" method="POST" action="{{ route('profile.password') }}">
            @csrf @method('PATCH')
            <h2 class="h-card">Change Password</h2>
            <div><label class="label" for="pw-current">Current password</label>
                <input id="pw-current" name="current_password" type="password" class="input" required autocomplete="current-password">
                @error('current_password')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="pw-new">New password</label>
                    <input id="pw-new" name="password" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                    @error('password')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="pw-confirm">Confirm new password</label>
                    <input id="pw-confirm" name="password_confirmation" type="password" class="input" required minlength="8" autocomplete="new-password"></div>
            </div>
            <button type="submit" class="btn rounded-xl bg-navy px-5 py-3 text-white hover:brightness-125">Change Password</button>
        </form>
    </div>
</section>
@endsection

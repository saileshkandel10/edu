@extends('layouts.app')
@section('title', 'Get Started — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-lg">
        <div class="card p-7">
            <h1 class="h-sub text-center">Start Learning With Aarem</h1>
            <p class="caption mt-2 text-center text-muted">Create your student account for Class 8–12 (SEE & +2) or Bachelor / Master programs (BBA, BBM, BIM, BBS, MBA, MBS).</p>
            <form class="mt-6 space-y-4" method="POST" action="{{ route('register.store') }}"
                  x-data="{ program: '{{ old('program_id') }}', maxSemester: 8, school: false,
                            programs: @js($programs->map(fn ($p) => ['id' => $p->id, 'max' => $p->isSchool() ? 0 : ($p->academicLevel?->slug === 'master' ? 4 : 8), 'school' => $p->isSchool()])->values()),
                            sync() { const p = this.programs.find(p => String(p.id) === String(this.program)); this.maxSemester = p ? p.max : 8; this.school = p ? p.school : false; } }"
                  x-init="sync()">
                @csrf
                {{-- Honeypot: hidden from real visitors --}}
                <div class="hidden" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
                <div><label class="label" for="r-name">Student full name</label>
                    <input id="r-name" name="name" class="input" required autocomplete="name" value="{{ old('name') }}" placeholder="Student name">
                    @error('name')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="r-email">Email</label>
                    <input id="r-email" name="email" type="email" class="input" required autocomplete="email" value="{{ old('email') }}" placeholder="you@example.com">
                    @error('email')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="r-phone">Phone / WhatsApp</label>
                        <input id="r-phone" name="phone" class="input" required autocomplete="tel" value="{{ old('phone') }}" placeholder="98XXXXXXXX">
                        @error('phone')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="r-program">Program</label>
                        <select id="r-program" name="program_id" class="input" required x-model="program" @change="sync()">
                            <option value="">Select program</option>
                            @foreach ($programs->groupBy(fn ($p) => $p->academicLevel?->name ?? 'Programs') as $levelName => $group)
                                <optgroup label="{{ $levelName }}">
                                    @foreach ($group as $program)
                                        <option value="{{ $program->id }}" @selected(old('program_id') == $program->id)>{{ $program->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('program_id')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2" x-show="!school" x-cloak>
                    <div><label class="label" for="r-semester">Semester</label>
                        <select id="r-semester" name="semester_number" class="input" :required="!school" :disabled="school">
                            <option value="">Select semester</option>
                            @for ($i = 1; $i <= 8; $i++)
                                <option value="{{ $i }}" x-show="{{ $i }} <= maxSemester" @selected(old('semester_number') == $i)>{{ \App\Models\Semester::ordinalName($i) }}</option>
                            @endfor
                        </select>
                        @error('semester_number')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="r-university">University</label>
                        <select id="r-university" name="university" class="input" :required="!school" :disabled="school">
                            <option value="">Select university</option>
                            @foreach ($universities as $university)
                                <option value="{{ $university }}" @selected(old('university') === $university)>{{ $university }}</option>
                            @endforeach
                        </select>
                        @error('university')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                </div>
                <div><label class="label" for="r-pass">Create password</label>
                    <input id="r-pass" name="password" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                    @error('password')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="r-pass2">Confirm password</label>
                    <input id="r-pass2" name="password_confirmation" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Repeat your password"></div>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Create Student Account</button>
                <p class="caption text-center text-muted">After registering, request enrolment in a course — the academy confirms fees and payment on WhatsApp.</p>
            </form>
            <p class="mt-5 text-center text-[15px] text-muted">Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-primary">Login</a></p>
        </div>
    </div>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Get Started — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-lg">
        <div class="card p-7">
            <h1 class="h-sub text-center">Start Learning With Aarem</h1>
            <p class="caption mt-2 text-center text-muted">Student registration opens with student accounts in a later batch. Send an enquiry and we will guide you.</p>
            <form class="mt-6 space-y-4" x-data="demoForm" @submit.prevent="submit($event)">
                <div><label class="label" for="r-name">Student full name</label>
                    <input id="r-name" class="input" required autocomplete="name" placeholder="Student name"></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="r-phone">Phone / WhatsApp</label>
                        <input id="r-phone" class="input" required autocomplete="tel" placeholder="98XXXXXXXX"></div>
                    <div><label class="label" for="r-program">Program</label>
                        <select id="r-program" class="input" required><option value="">Select program</option>
                        @foreach ($programs as $program)<option>{{ $program->name }} ({{ $program->academicLevel?->name }})</option>@endforeach</select></div>
                </div>
                <div><label class="label" for="r-semester">Semester</label>
                    <select id="r-semester" class="input"><option value="">Select semester</option>
                    @foreach (['1st', '2nd', '3rd', '4th', '5th', '6th', '7th', '8th'] as $ordinal)<option>{{ $ordinal }} Semester</option>@endforeach</select></div>
                <div><label class="label" for="r-pass">Create password</label>
                    <input id="r-pass" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters"></div>
                <p x-show="sent" x-cloak class="rounded-xl bg-success/10 px-4 py-3 text-[15px] font-medium text-success">
                    Thank you! Student registration is not active yet — please send an enquiry or message us on WhatsApp to enrol.
                </p>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Get Started</button>
            </form>
            <p class="mt-5 text-center text-[15px] text-muted">Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-primary">Login</a></p>
        </div>
    </div>
</section>
@endsection

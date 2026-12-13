@extends('layouts.app')
@section('title', 'Login — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-md">
        <div class="card p-7">
            <h1 class="h-sub text-center">Welcome Back</h1>
            <p class="caption mt-2 text-center text-muted">Student login opens with student accounts in a later batch.</p>
            <form class="mt-6 space-y-4" x-data="demoForm" @submit.prevent="submit($event)">
                <div><label class="label" for="l-email">Email or phone</label>
                    <input id="l-email" class="input" required autocomplete="username" placeholder="you@example.com"></div>
                <div><label class="label" for="l-pass">Password</label>
                    <input id="l-pass" type="password" class="input" required autocomplete="current-password" placeholder="••••••••"></div>
                <p x-show="sent" x-cloak class="rounded-xl bg-accent/15 px-4 py-3 text-[15px] font-medium text-navy">
                    Student login is not active yet. Please send an enquiry to get started.
                </p>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Login</button>
            </form>
            <p class="mt-5 text-center text-[15px] text-muted">New to Aarem?
                <a href="{{ route('register') }}" class="font-semibold text-primary">Get Started</a></p>
        </div>
    </div>
</section>
@endsection

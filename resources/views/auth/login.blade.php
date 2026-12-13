@extends('layouts.app')
@section('title', 'Student Login — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-md">
        <div class="card p-7">
            <h1 class="h-sub text-center">Welcome Back</h1>
            <p class="caption mt-2 text-center text-muted">Log in to your Aarem student account.</p>
            <form class="mt-6 space-y-4" method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div><label class="label" for="l-email">Email</label>
                    <input id="l-email" name="email" type="email" class="input" required autocomplete="email"
                           value="{{ old('email') }}" placeholder="you@example.com">
                    @error('email')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="l-pass">Password</label>
                    <input id="l-pass" name="password" type="password" class="input" required autocomplete="current-password" placeholder="••••••••">
                    @error('password')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 text-[15px] text-heading">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line text-primary">
                        Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="text-[15px] font-semibold text-primary">Forgot password?</a>
                </div>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Login</button>
            </form>
            <p class="mt-5 text-center text-[15px] text-muted">New to Aarem?
                <a href="{{ route('register') }}" class="font-semibold text-primary">Get Started</a></p>
        </div>
    </div>
</section>
@endsection

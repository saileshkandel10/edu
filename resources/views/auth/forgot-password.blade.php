@extends('layouts.app')
@section('title', 'Forgot Password — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-md">
        <div class="card p-7">
            <h1 class="h-sub text-center">Forgot Password</h1>
            <p class="caption mt-2 text-center text-muted">Enter your account email and we will send a password reset link.</p>
            <form class="mt-6 space-y-4" method="POST" action="{{ route('password.email') }}">
                @csrf
                <div><label class="label" for="f-email">Email</label>
                    <input id="f-email" name="email" type="email" class="input" required autocomplete="email" value="{{ old('email') }}" placeholder="you@example.com">
                    @error('email')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Send Reset Link</button>
            </form>
            <p class="mt-5 text-center text-[15px] text-muted">Remembered it?
                <a href="{{ route('login') }}" class="font-semibold text-primary">Back to Login</a></p>
        </div>
    </div>
</section>
@endsection

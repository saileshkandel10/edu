@extends('layouts.app')
@section('title', 'Reset Password — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-md">
        <div class="card p-7">
            <h1 class="h-sub text-center">Reset Password</h1>
            <p class="caption mt-2 text-center text-muted">Choose a new password for your Aarem student account.</p>
            <form class="mt-6 space-y-4" method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div><label class="label" for="rp-email">Email</label>
                    <input id="rp-email" name="email" type="email" class="input" required autocomplete="email" value="{{ old('email', $email) }}" placeholder="you@example.com">
                    @error('email')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="rp-pass">New password</label>
                    <input id="rp-pass" name="password" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                    @error('password')<p class="caption mt-1 font-medium text-red-700">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="rp-pass2">Confirm new password</label>
                    <input id="rp-pass2" name="password_confirmation" type="password" class="input" required minlength="8" autocomplete="new-password" placeholder="Repeat your password"></div>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Reset Password</button>
            </form>
        </div>
    </div>
</section>
@endsection

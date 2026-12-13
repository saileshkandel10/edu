@extends('layouts.app')
@section('title', 'Verify Email — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-md">
        <div class="card p-7 text-center">
            <h1 class="h-sub">Verify Your Email</h1>
            <p class="mt-3 text-[15px] text-muted">Your account works fully right now — verification is optional until email sending is switched on.
            @if ($mailConfigured)
                We sent a verification link to <strong class="text-heading">{{ auth()->user()->email }}</strong>. Click it to verify.
            @else
                Email sending is not configured yet, so no link can be sent at the moment.
            @endif
            </p>
            @if ($mailConfigured)
                <form class="mt-6" method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Resend Verification Link</button>
                </form>
            @endif
            <a href="{{ route('dashboard') }}" class="btn mt-3 block w-full rounded-xl border border-line px-5 py-3 text-heading hover:border-primary hover:text-primary">Go to Dashboard</a>
        </div>
    </div>
</section>
@endsection

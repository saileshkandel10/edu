@extends('layouts.app')
@section('title', 'Checkout — '.$course->title.' — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap max-w-2xl">
        <p class="caption font-semibold uppercase tracking-wide text-primary">Checkout</p>
        <h1 class="h-section mt-1">{{ $course->title }}</h1>
        <p class="mt-2 flex flex-wrap gap-1.5">
            @if ($course->program_label)<span class="chip bg-primary-light/60 text-primary-dark">{{ $course->program_label }}</span>@endif
            @if ($course->semester)<span class="chip bg-primary-light/60 text-primary-dark">{{ $course->semester->name }}</span>@endif
            <span class="chip bg-accent/15 text-heading">{{ $course->type_label }}</span>
        </p>

        <div class="card mt-6 p-6">
            <dl class="space-y-2 text-[15px]">
                <div class="flex justify-between gap-4"><dt class="text-muted">Course fee</dt><dd class="font-semibold text-heading">NPR {{ number_format((float) $course->effective_price, 2) }}</dd></div>
                @if ($discount > 0)
                    <div class="flex justify-between gap-4"><dt class="text-muted">Coupon {{ $coupon?->code }} ({{ $coupon?->label }})</dt><dd class="font-semibold text-success">− NPR {{ number_format($discount, 2) }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="font-semibold text-heading">Total to pay</dt><dd class="font-heading text-xl font-bold text-heading">NPR {{ number_format($total, 2) }}</dd></div>
            </dl>

            <form method="GET" action="{{ route('checkout.show', $course) }}" class="mt-5 flex gap-2">
                <input type="text" name="coupon" value="{{ request('coupon') }}" placeholder="Coupon code (if any)"
                       class="input uppercase" aria-label="Coupon code">
                <button type="submit" class="btn shrink-0 rounded-xl border border-line px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Apply</button>
            </form>
            @if (request('coupon') && ! $coupon)
                <p class="caption mt-2 text-red-700">That coupon code was not found.</p>
            @elseif ($coupon && $coupon->validationError($course))
                <p class="caption mt-2 text-red-700">{{ $coupon->validationError($course) }}</p>
            @endif
        </div>

        @if ((float) $course->effective_price <= 0)
            <div class="card mt-6 p-6 text-center">
                <p class="text-[15px] font-semibold text-heading">This course is free.</p>
                <form method="POST" action="{{ route('enrol.store', $course) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="btn rounded-xl bg-primary px-6 py-3 text-white hover:bg-primary-dark">Enrol Free</button>
                </form>
            </div>
        @elseif (empty($methods))
            <div class="card mt-6 border-accent/50 bg-accent/10 p-6">
                <p class="text-[15px] font-semibold text-heading">Online payment is not configured yet.</p>
                <p class="mt-1 text-[15px] text-muted">eSewa, Khalti and manual payment details have not been set up by the academy yet.
                    Please request enrolment and confirm payment on WhatsApp instead — no money is taken here.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('enrol.create', $course) }}" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Request Enrolment</a>
                    <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I want to enrol in '.$course->title.' and confirm payment.') }}"
                       target="_blank" rel="noopener" class="btn rounded-xl bg-success px-5 py-3 text-white hover:brightness-95">WhatsApp the Academy</a>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('checkout.store', $course) }}" class="card mt-6 p-6">
                @csrf
                <input type="hidden" name="coupon_code" value="{{ $discount > 0 ? $coupon->code : '' }}">
                <h2 class="h-card">Choose payment method</h2>
                <div class="mt-4 space-y-3">
                    @foreach (['esewa' => 'eSewa', 'khalti' => 'Khalti', 'manual' => 'Manual / bank transfer (upload receipt)'] as $key => $label)
                        @if (in_array($key, $methods, true))
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line px-4 py-3 hover:border-primary">
                                <input type="radio" name="payment_method" value="{{ $key }}" required
                                       @checked(old('payment_method', $methods[0]) === $key) class="h-4 w-4 accent-[#5A4BDA]">
                                <span class="text-[15px] font-semibold text-heading">{{ $label }}</span>
                            </label>
                        @else
                            <div class="flex items-center gap-3 rounded-xl border border-dashed border-line px-4 py-3 opacity-60">
                                <span class="text-[15px] font-semibold text-muted">{{ $label }}</span>
                                <span class="chip ml-auto bg-canvas text-muted">Not configured yet</span>
                            </div>
                        @endif
                    @endforeach
                </div>
                @error('payment_method') <p class="caption mt-2 text-red-700">{{ $message }}</p> @enderror
                @error('coupon_code') <p class="caption mt-2 text-red-700">{{ $message }}</p> @enderror

                <button type="submit" class="btn mt-6 w-full rounded-xl bg-primary px-5 py-3.5 text-white hover:bg-primary-dark">
                    Pay NPR {{ number_format($total, 2) }}
                </button>
                <p class="caption mt-3 text-center text-muted">
                    By paying you agree to our <a href="{{ route('refund-policy') }}" class="font-semibold text-primary underline">Refund Policy</a>.
                    Your enrolment is confirmed automatically after successful payment
                    (manual payments after receipt verification).
                </p>
            </form>
        @endif

        <a href="{{ route('courses.show', $course->slug) }}" class="mt-4 block text-center text-[15px] font-semibold text-primary">Back to course</a>
    </div>
</section>
@endsection

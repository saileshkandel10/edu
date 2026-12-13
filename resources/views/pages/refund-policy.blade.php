@extends('layouts.app')
@section('title', 'Refund Policy — Aarem')
@section('content')
<section class="section">
    <div class="wrap max-w-3xl">
        <h1 class="h-section">Refund Policy</h1>
        <p class="mt-3 rounded-xl bg-accent/15 px-4 py-3 text-[15px] font-medium text-heading">
            Draft — placeholder text. The academy will confirm and publish the final refund policy before
            online payments open to the public. Nothing here is a binding promise yet.
        </p>
        <div class="mt-8 space-y-4 text-[15px] leading-relaxed text-muted">
            <p><strong class="text-heading">Before classes start:</strong> if you paid for a course and ask to cancel
                before the first live class of that course/batch, the academy aims to refund the course fee in full
                to the original payment method (eSewa/Khalti/bank), after verifying your order number.</p>
            <p><strong class="text-heading">After classes start:</strong> refunds, if any, are decided case by case by
                the academy, considering classes already attended and materials already provided.</p>
            <p><strong class="text-heading">Duplicate or failed payments:</strong> if money was deducted but your
                enrolment was not confirmed (for example a duplicate charge), contact the academy on WhatsApp with
                your order number and payment screenshot — verified duplicate payments will be returned.</p>
            <p><strong class="text-heading">How to request:</strong> message the academy on WhatsApp or the
                <a class="font-semibold text-primary" href="{{ route('contact') }}">contact page</a> with your name,
                order number and reason. Approved refunds are processed back through the original channel;
                gateway/bank processing time is outside the academy's control.</p>
            <p><strong class="text-heading">Coupon orders:</strong> discounts from coupons are not refundable in cash;
                only the amount actually paid can be refunded.</p>
        </div>
    </div>
</section>
@endsection

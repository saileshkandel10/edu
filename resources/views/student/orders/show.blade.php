@extends('layouts.app')
@section('title', 'Order '.$order->order_number.' — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap max-w-2xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="caption font-semibold uppercase tracking-wide text-primary">Order {{ $order->order_number }}</p>
                <h1 class="h-sub mt-1">{{ $order->course?->title }}</h1>
            </div>
            <span class="chip {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
        </div>

        <div class="card mt-6 p-6">
            <dl class="space-y-2 text-[15px]">
                <div class="flex justify-between gap-4"><dt class="text-muted">Course fee</dt><dd class="font-semibold text-heading">NPR {{ number_format((float) $order->amount, 2) }}</dd></div>
                @if ((float) $order->discount > 0)
                    <div class="flex justify-between gap-4"><dt class="text-muted">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</dt><dd class="font-semibold text-success">− NPR {{ number_format((float) $order->discount, 2) }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="font-semibold text-heading">Total</dt><dd class="font-heading text-xl font-bold text-heading">{{ $order->total_label }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted">Payment method</dt><dd class="font-semibold text-heading">{{ $order->method_label }}</dd></div>
                @if ($order->paid_at)
                    <div class="flex justify-between gap-4"><dt class="text-muted">Paid on</dt><dd class="font-semibold text-heading">{{ $order->paid_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }}</dd></div>
                @endif
                @if ($order->note)
                    <div class="rounded-xl bg-accent/15 px-4 py-3"><dt class="caption font-semibold text-heading">Note from academy</dt><dd class="text-[15px] text-heading">{{ $order->note }}</dd></div>
                @endif
            </dl>

            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('orders.invoice', $order) }}" class="btn rounded-xl border border-line px-4 py-2.5 text-heading hover:border-primary hover:text-primary">View / Print Invoice</a>
                @if ($order->isPaid())
                    <a href="{{ route('my-courses') }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Go to My Courses</a>
                @elseif (in_array($order->status, ['failed', 'cancelled'], true) && $order->course)
                    <a href="{{ route('checkout.show', $order->course) }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Retry Payment</a>
                @endif
            </div>
        </div>

        @if ($order->payment_method === 'manual' && ! $order->isPaid())
            <div class="card mt-6 p-6">
                <h2 class="h-card">Pay manually, then upload your receipt</h2>
                <dl class="mt-4 space-y-2 text-[15px]">
                    @if ($manualDetails['bank_name'])
                        <div class="flex justify-between gap-4"><dt class="text-muted">Bank</dt><dd class="font-semibold text-heading">{{ $manualDetails['bank_name'] }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Account name</dt><dd class="font-semibold text-heading">{{ $manualDetails['account_name'] ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-muted">Account number</dt><dd class="font-semibold text-heading">{{ $manualDetails['account_number'] }}</dd></div>
                    @endif
                    @if ($manualDetails['esewa_id'])
                        <div class="flex justify-between gap-4"><dt class="text-muted">eSewa ID</dt><dd class="font-semibold text-heading">{{ $manualDetails['esewa_id'] }}</dd></div>
                    @endif
                    @if ($manualDetails['khalti_id'])
                        <div class="flex justify-between gap-4"><dt class="text-muted">Khalti ID</dt><dd class="font-semibold text-heading">{{ $manualDetails['khalti_id'] }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-4"><dt class="text-muted">Amount</dt><dd class="font-semibold text-heading">{{ $order->total_label }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">Reference / remarks</dt><dd class="font-semibold text-heading">{{ $order->order_number }}</dd></div>
                </dl>
                @if ($manualDetails['instructions'])
                    <p class="mt-3 rounded-xl bg-canvas px-4 py-3 text-[15px] text-muted">{{ $manualDetails['instructions'] }}</p>
                @endif

                @if ($order->status === 'pending_verification')
                    <p class="mt-4 rounded-xl bg-accent/15 px-4 py-3 text-[15px] font-medium text-heading">
                        Receipt received — pending verification by the academy. You can replace it below if needed.
                    </p>
                @endif

                <form method="POST" action="{{ route('orders.receipt.upload', $order) }}" enctype="multipart/form-data" class="mt-5">
                    @csrf
                    <label for="receipt" class="label">Payment receipt (image or PDF, max 5 MB)</label>
                    <input id="receipt" name="receipt" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="input">
                    @error('receipt') <p class="caption mt-1 text-red-700">{{ $message }}</p> @enderror
                    <button type="submit" class="btn mt-4 rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Upload Receipt</button>
                    @if ($order->receipt_path)
                        <a href="{{ route('orders.receipt', $order) }}" class="btn ml-2 rounded-xl border border-line px-4 py-3 text-heading hover:border-primary hover:text-primary">Download uploaded receipt</a>
                    @endif
                </form>
            </div>
        @endif

        <a href="{{ route('orders.index') }}" class="mt-4 block text-center text-[15px] font-semibold text-primary">← Payment history</a>
    </div>
</section>
@endsection

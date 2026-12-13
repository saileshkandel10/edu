@extends('layouts.admin')
@section('title', 'Order '.$order->order_number)
@section('heading', 'Order '.$order->order_number)
@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h2 class="font-heading text-lg font-bold">{{ $order->course?->title }}</h2>
                <span class="chip {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
            </div>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="caption text-muted">Student</dt><dd class="font-semibold">{{ $order->user?->name }} ({{ $order->user?->email }})</dd></div>
                <div><dt class="caption text-muted">Phone / WhatsApp</dt><dd class="font-semibold">{{ $order->user?->phone ?: '—' }}
                    @if ($order->user?->whatsapp_url)<a class="text-primary underline" target="_blank" rel="noopener" href="{{ $order->user->whatsapp_url }}">Chat</a>@endif</dd></div>
                <div><dt class="caption text-muted">Program</dt><dd class="font-semibold">{{ $order->user?->study_label ?: '—' }}</dd></div>
                <div><dt class="caption text-muted">Enrolment</dt><dd class="font-semibold">{{ $order->enrolment ? ucfirst($order->enrolment->status) : 'Not linked yet' }}</dd></div>
                <div><dt class="caption text-muted">Course fee</dt><dd class="font-semibold">NPR {{ number_format((float) $order->amount, 2) }}</dd></div>
                <div><dt class="caption text-muted">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</dt><dd class="font-semibold">NPR {{ number_format((float) $order->discount, 2) }}</dd></div>
                <div><dt class="caption text-muted">Total</dt><dd class="font-heading text-lg font-extrabold">{{ $order->total_label }}</dd></div>
                <div><dt class="caption text-muted">Method</dt><dd class="font-semibold">{{ $order->method_label }}</dd></div>
                <div><dt class="caption text-muted">Gateway reference</dt><dd class="font-semibold">{{ $order->gateway_ref ?: '—' }}</dd></div>
                <div><dt class="caption text-muted">Paid at</dt><dd class="font-semibold">{{ $order->paid_at?->timezone('Asia/Kathmandu')->format('d M Y, h:i A') ?: '—' }}</dd></div>
                @if ($order->note)
                    <div class="sm:col-span-2"><dt class="caption text-muted">Note</dt><dd class="font-semibold">{{ $order->note }}</dd></div>
                @endif
            </dl>
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('orders.invoice', $order) }}" class="btn rounded-xl border border-line px-4 py-2.5 hover:border-primary hover:text-primary">Invoice</a>
                @if ($order->receipt_path)
                    <a href="{{ route('orders.receipt', $order) }}" class="btn rounded-xl border border-line px-4 py-2.5 hover:border-primary hover:text-primary">Download receipt</a>
                @endif
                <a href="{{ route('admin.orders.index') }}" class="btn rounded-xl px-4 py-2.5 text-primary">← All orders</a>
            </div>
        </section>

        <aside class="space-y-6">
            @if ($order->payment_method === 'manual' && in_array($order->status, ['pending', 'pending_verification', 'failed'], true))
                <section class="card p-6">
                    <h2 class="font-heading text-lg font-bold">Verify manual payment</h2>
                    <p class="caption mt-1 text-muted">Check the receipt against your bank/wallet statement before approving.
                        Approval marks the order paid and approves the enrolment.</p>
                    <form method="POST" action="{{ route('admin.orders.verify', $order) }}" class="mt-4 space-y-3">
                        @csrf @method('PATCH')
                        <div>
                            <label class="label" for="verify-note">Note to student (optional)</label>
                            <textarea id="verify-note" name="note" rows="2" class="input">{{ old('note') }}</textarea>
                        </div>
                        <button name="decision" value="approve" class="btn w-full rounded-xl bg-success px-5 py-3 text-white hover:brightness-95">Approve — mark paid</button>
                        <button name="decision" value="reject" class="btn w-full rounded-xl border border-red-300 px-5 py-3 text-red-700 hover:bg-red-50">Reject receipt</button>
                    </form>
                </section>
            @endif

            @if ($order->status === 'paid')
                <section class="card p-6">
                    <h2 class="font-heading text-lg font-bold">Record refund</h2>
                    <p class="caption mt-1 text-muted">This records the refund in the system only. The actual money return
                        must be processed via eSewa/Khalti/bank by the academy — no gateway refund API is called.</p>
                    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="mt-4 space-y-3"
                          onsubmit="return confirm('Record this order as refunded?')">
                        @csrf @method('PATCH')
                        <div>
                            <label class="label" for="refund-note">Refund note (required)</label>
                            <textarea id="refund-note" name="note" rows="2" required class="input">{{ old('note') }}</textarea>
                        </div>
                        <button class="btn w-full rounded-xl border border-red-300 px-5 py-3 text-red-700 hover:bg-red-50">Mark refunded (record only)</button>
                    </form>
                </section>
            @endif
        </aside>
    </div>
@endsection

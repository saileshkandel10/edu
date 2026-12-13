@extends('layouts.app')
@section('title', 'Invoice '.$order->order_number.' — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap max-w-3xl">
        <div class="card p-8 print:border-0 print:shadow-none">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line pb-5">
                <div>
                    <p class="font-heading text-2xl font-bold text-heading">Aarem <span class="text-accent">Online Educational Academy</span></p>
                    <p class="caption text-muted">{{ \App\Models\Setting::get('contact_location', 'Kathmandu, Nepal') }} ·
                        {{ \App\Models\Setting::get('contact_phone', '') }}</p>
                </div>
                <div class="text-right">
                    <p class="font-heading text-xl font-bold text-heading">Invoice</p>
                    <p class="caption text-muted">{{ $order->order_number }}<br>
                        {{ $order->created_at->timezone('Asia/Kathmandu')->format('d M Y') }}</p>
                    <span class="chip mt-1 {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
                </div>
            </div>

            <div class="grid gap-6 py-5 sm:grid-cols-2 text-[15px]">
                <div>
                    <p class="caption font-semibold uppercase tracking-wide text-muted">Billed to</p>
                    <p class="mt-1 font-semibold text-heading">{{ $order->user?->name }}</p>
                    <p class="text-muted">{{ $order->user?->email }}<br>{{ $order->user?->phone }}</p>
                </div>
                <div>
                    <p class="caption font-semibold uppercase tracking-wide text-muted">Payment</p>
                    <p class="mt-1 text-heading">{{ $order->method_label }}
                        @if ($order->paid_at)<br><span class="text-muted">Paid {{ $order->paid_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }}</span>@endif
                        @if ($order->gateway_ref)<br><span class="text-muted">Ref: {{ $order->gateway_ref }}</span>@endif
                    </p>
                </div>
            </div>

            <div class="table-scroll"><table class="w-full text-left text-[15px]">
                <thead>
                    <tr class="border-y border-line text-muted">
                        <th class="py-2.5 font-semibold">Course</th>
                        <th class="py-2.5 text-right font-semibold">Amount (NPR)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b border-line">
                        <td class="py-3 font-medium text-heading">{{ $order->course?->title }}</td>
                        <td class="py-3 text-right">{{ number_format((float) $order->amount, 2) }}</td>
                    </tr>
                    @if ((float) $order->discount > 0)
                        <tr class="border-b border-line">
                            <td class="py-3 text-muted">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</td>
                            <td class="py-3 text-right text-success">− {{ number_format((float) $order->discount, 2) }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td class="py-3 font-heading font-bold text-heading">Total</td>
                        <td class="py-3 text-right font-heading font-bold text-heading">{{ number_format((float) $order->total, 2) }}</td>
                    </tr>
                </tbody>
            </table></div>

            <p class="caption mt-6 text-muted">Thank you for learning with Aarem Online Educational Academy — Learn Smart. Achieve More.
                For questions about this invoice, contact the academy on WhatsApp with your order number.</p>
        </div>
        <div class="mt-5 flex flex-wrap gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Print / Save as PDF</button>
            <a href="{{ route('orders.show', $order) }}" class="btn rounded-xl border border-line bg-white px-5 py-3 text-heading hover:border-primary hover:text-primary">Back to order</a>
        </div>
    </div>
</section>
<style>@media print { header, footer { display: none !important; } }</style>
@endsection

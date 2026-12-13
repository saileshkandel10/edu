@extends('layouts.app')
@section('title', 'Payment History — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap max-w-4xl">
        <h1 class="h-section">Payment History</h1>
        <p class="lead mt-2 text-muted">Your course orders and invoices.</p>
        <div class="mt-8 space-y-3">
            @forelse ($orders as $order)
                <a href="{{ route('orders.show', $order) }}" class="card card-hover flex flex-wrap items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-heading">{{ $order->course?->title }}</p>
                        <p class="caption text-muted">{{ $order->order_number }} · {{ $order->created_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }} · {{ $order->method_label }}</p>
                    </div>
                    <span class="font-semibold text-heading">{{ $order->total_label }}</span>
                    <span class="chip {{ $order->status_badge_classes }}">{{ $order->status_label }}</span>
                </a>
            @empty
                <div class="card p-8 text-center">
                    <p class="text-[15px] text-muted">No payments yet.</p>
                    <a href="{{ route('courses.index') }}" class="btn mt-4 inline-block rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Browse Courses</a>
                </div>
            @endforelse
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    </div>
</section>
@endsection

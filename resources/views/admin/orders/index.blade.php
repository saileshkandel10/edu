@extends('layouts.admin')
@section('title', 'Orders')
@section('heading', 'Orders')
@section('content')
    @if ($pendingVerification > 0)
        <div class="mb-5 rounded-xl border border-accent/50 bg-accent/10 px-4 py-3 text-sm font-semibold text-heading">
            {{ $pendingVerification }} manual payment(s) waiting for receipt verification.
            <a class="text-primary underline" href="{{ route('admin.orders.index', ['status' => 'pending_verification']) }}">Review now</a>
        </div>
    @endif

    <form method="GET" class="card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-52 flex-1">
            <label class="label" for="q">Search</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Order no, student, email, course" class="input">
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                <option value="">All statuses</option>
                @foreach (\App\Models\Order::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="method">Method</label>
            <select id="method" name="method" class="input">
                <option value="">All methods</option>
                @foreach (['esewa' => 'eSewa', 'khalti' => 'Khalti', 'manual' => 'Manual'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('method') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Filter</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead><tr class="border-b border-line text-muted">
                <th class="px-4 py-3 font-semibold">Order</th>
                <th class="px-4 py-3 font-semibold">Student</th>
                <th class="px-4 py-3 font-semibold">Course</th>
                <th class="px-4 py-3 font-semibold">Total</th>
                <th class="px-4 py-3 font-semibold">Method</th>
                <th class="px-4 py-3 font-semibold">Status</th>
                <th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr class="border-b border-line last:border-0 hover:bg-canvas">
                    <td class="px-4 py-3"><span class="font-semibold">{{ $order->order_number }}</span><br>
                        <span class="caption text-muted">{{ $order->created_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }}</span></td>
                    <td class="px-4 py-3">{{ $order->user?->name }}<br><span class="caption text-muted">{{ $order->user?->email }}</span></td>
                    <td class="px-4 py-3">{{ $order->course?->title }}</td>
                    <td class="px-4 py-3 font-semibold">{{ $order->total_label }}</td>
                    <td class="px-4 py-3">{{ $order->method_label }}</td>
                    <td class="px-4 py-3"><span class="chip {{ $order->status_badge_classes }}">{{ $order->status_label }}</span></td>
                    <td class="px-4 py-3 text-right"><a class="font-semibold text-primary underline" href="{{ route('admin.orders.show', $order) }}">View</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-muted">No orders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $orders->links() }}</div>
@endsection

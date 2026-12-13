@extends('layouts.teacher')
@section('title', 'Earnings')
@section('heading', 'Earnings Estimate')
@section('content')
    @if ($share === null)
        <div class="card p-8 text-center">
            <p class="font-heading text-lg font-bold">Revenue share not configured by academy</p>
            <p class="caption mx-auto mt-2 max-w-md text-muted">Your paid course sales total NPR {{ number_format($gross, 2) }} so far. Once the academy admin sets your revenue-share percentage, your estimated earnings will appear here.</p>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card p-5"><p class="caption text-muted">Paid sales (your courses)</p><p class="font-heading text-2xl font-bold">NPR {{ number_format($gross, 2) }}</p></div>
            <div class="card p-5"><p class="caption text-muted">Your revenue share</p><p class="font-heading text-2xl font-bold">{{ rtrim(rtrim(number_format($share, 2), '0'), '.') }}%</p></div>
            <div class="card p-5"><p class="caption text-muted">Estimated earnings</p><p class="font-heading text-2xl font-bold text-primary">NPR {{ number_format($estimate, 2) }}</p></div>
        </div>
        <p class="caption mt-3 text-muted">Estimate only, based on paid orders (refunds excluded). Payouts are settled by the academy outside this system — this page is a record, not a payment.</p>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="card p-5 sm:p-6">
                <h2 class="font-heading text-lg font-bold">Monthly breakdown</h2>
                <div class="table-scroll"><table class="mt-4 w-full text-left text-sm">
                    <thead><tr class="border-b border-line text-muted"><th class="py-2 font-semibold">Month</th><th class="py-2 font-semibold">Orders</th><th class="py-2 font-semibold">Sales</th><th class="py-2 text-right font-semibold">Your estimate</th></tr></thead>
                    <tbody>
                    @forelse ($monthly as $row)
                        <tr class="border-b border-line/70 last:border-0">
                            <td class="py-2.5 font-semibold">{{ \Illuminate\Support\Carbon::parse($row['month'].'-01')->format('M Y') }}</td>
                            <td class="py-2.5">{{ $row['orders'] }}</td>
                            <td class="py-2.5">NPR {{ number_format($row['gross'], 2) }}</td>
                            <td class="py-2.5 text-right font-semibold text-primary">NPR {{ number_format($row['estimate'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-muted">No paid orders yet.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </section>
            <section class="card p-5 sm:p-6">
                <h2 class="font-heading text-lg font-bold">By course</h2>
                <div class="table-scroll"><table class="mt-4 w-full text-left text-sm">
                    <thead><tr class="border-b border-line text-muted"><th class="py-2 font-semibold">Course</th><th class="py-2 font-semibold">Orders</th><th class="py-2 font-semibold">Sales</th><th class="py-2 text-right font-semibold">Your estimate</th></tr></thead>
                    <tbody>
                    @forelse ($byCourse as $row)
                        <tr class="border-b border-line/70 last:border-0">
                            <td class="py-2.5 font-semibold">{{ $row['course'] }}</td>
                            <td class="py-2.5">{{ $row['orders'] }}</td>
                            <td class="py-2.5">NPR {{ number_format($row['gross'], 2) }}</td>
                            <td class="py-2.5 text-right font-semibold text-primary">NPR {{ number_format($row['estimate'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-muted">No paid orders yet.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </section>
        </div>

        <section class="card mt-6 p-5 sm:p-6">
            <h2 class="font-heading text-lg font-bold">Recent paid orders</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($paid as $order)
                    <li class="flex flex-wrap gap-2 rounded-xl border border-line px-4 py-2.5">
                        <span class="font-semibold">{{ $order->order_number }}</span>
                        <span class="text-muted">{{ $order->course?->title }}</span>
                        <span class="ml-auto font-semibold">NPR {{ number_format((float) $order->total, 2) }}</span>
                        <span class="caption text-muted">{{ $order->paid_at?->timezone('Asia/Kathmandu')->format('d M Y') }}</span>
                    </li>
                @empty
                    <li class="text-muted">No paid orders yet.</li>
                @endforelse
            </ul>
        </section>
    @endif
@endsection

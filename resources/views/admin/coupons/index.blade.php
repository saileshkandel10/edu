@extends('layouts.admin')
@section('title', 'Coupons')
@section('heading', 'Coupons')
@section('content')
    <div class="mb-5 flex justify-end">
        <a href="{{ route('admin.coupons.create') }}" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">+ New Coupon</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead><tr class="border-b border-line text-muted">
                <th class="px-4 py-3 font-semibold">Code</th>
                <th class="px-4 py-3 font-semibold">Discount</th>
                <th class="px-4 py-3 font-semibold">Course</th>
                <th class="px-4 py-3 font-semibold">Used</th>
                <th class="px-4 py-3 font-semibold">Validity</th>
                <th class="px-4 py-3 font-semibold">Active</th>
                <th class="px-4 py-3"></th>
            </tr></thead>
            <tbody>
            @forelse ($coupons as $coupon)
                <tr class="border-b border-line last:border-0 hover:bg-canvas">
                    <td class="px-4 py-3 font-heading font-bold">{{ $coupon->code }}</td>
                    <td class="px-4 py-3">{{ $coupon->label }}</td>
                    <td class="px-4 py-3">{{ $coupon->course?->title ?: 'All courses' }}</td>
                    <td class="px-4 py-3">{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
                    <td class="px-4 py-3">{{ $coupon->starts_at?->format('d M Y') ?: '—' }} → {{ $coupon->expires_at?->format('d M Y') ?: 'no expiry' }}</td>
                    <td class="px-4 py-3"><span class="chip {{ $coupon->active ? 'bg-success/10 text-success' : 'bg-canvas text-muted' }}">{{ $coupon->active ? 'Active' : 'Off' }}</span></td>
                    <td class="px-4 py-3 text-right">
                        <a class="font-semibold text-primary underline" href="{{ route('admin.coupons.edit', $coupon) }}">Edit</a>
                        <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="ml-3 inline"
                              onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')">
                            @csrf @method('DELETE')
                            <button class="font-semibold text-red-700 underline">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-muted">No coupons yet. Create one for admission offers.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $coupons->links() }}</div>
@endsection

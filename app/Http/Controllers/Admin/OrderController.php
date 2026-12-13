<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::query()
            ->with(['user:id,name,email', 'course:id,title'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('method'), fn ($q) => $q->where('payment_method', $request->string('method')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q').'%';
                $q->where(fn ($w) => $w->where('order_number', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))
                    ->orWhereHas('course', fn ($c) => $c->where('title', 'like', $term)));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'pendingVerification' => Order::where('status', 'pending_verification')->count(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user.program', 'course', 'enrolment', 'coupon']);

        return view('admin.orders.show', ['order' => $order]);
    }

    /** Manual payment verification: approve marks paid + unlocks enrolment. */
    public function verify(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        abort_unless($order->payment_method === 'manual', 422);

        if ($validated['decision'] === 'approve') {
            if ($validated['note'] ?? null) {
                $order->update(['note' => $validated['note']]);
            }
            $orders->markPaid($order, null, ['manual_verified_by' => $request->user()->id]);

            return back()->with('success', 'Payment verified — order marked paid and enrolment approved.');
        }

        $order->update([
            'status' => 'failed',
            'note' => $validated['note'] ?? 'Receipt could not be verified. Please upload a clear receipt or contact the academy.',
        ]);

        return back()->with('success', 'Manual payment rejected. The student can upload a new receipt.');
    }

    /**
     * Record a refund. Gateway refund APIs are not called automatically:
     * eSewa/Khalti refunds are processed by the academy with the gateway
     * (merchant dashboard/support), then recorded here honestly.
     */
    public function refund(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        abort_unless($order->status === 'paid', 422);

        $order->update([
            'status' => 'refunded',
            'note' => $validated['note'],
            'meta' => array_merge($order->meta ?? [], [
                'refund_recorded_by' => $request->user()->id,
                'refund_recorded_at' => now()->toIso8601String(),
                'refund_via_gateway_api' => false,
            ]),
        ]);

        return back()->with('success', 'Refund recorded. Process the actual money return via the gateway/bank if not already done.');
    }
}

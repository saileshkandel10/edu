<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Payments\EsewaService;
use App\Services\Payments\KhaltiService;
use App\Services\Payments\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Gateway return/callback endpoints (Batch 5).
 *
 * These are GET redirects from eSewa/Khalti, so there is no CSRF token;
 * safety comes from verifying the eSewa signature + status-check API
 * and the Khalti lookup API server-side, matching amounts, and the
 * idempotent OrderService::markPaid(). Callback query parameters alone
 * are never trusted as proof of payment.
 */
class PaymentCallbackController extends Controller
{
    public function esewaSuccess(Request $request, EsewaService $esewa, OrderService $orders): RedirectResponse
    {
        $payload = $esewa->decodeCallback($request->query('data'));
        if (! $payload) {
            return redirect()->route('orders.index')
                ->with('error', 'We could not verify that eSewa response. If money was deducted, contact the academy on WhatsApp.');
        }

        $order = Order::where('order_number', $payload['transaction_uuid'] ?? '')->first();
        if (! $order || $order->payment_method !== 'esewa') {
            return redirect()->route('orders.index')->with('error', 'Payment order not found.');
        }

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order)->with('success', 'Payment already confirmed.');
        }

        $amountMatches = isset($payload['total_amount'])
            && abs((float) str_replace(',', '', (string) $payload['total_amount']) - (float) $order->total) < 0.01;
        $status = $esewa->checkStatus($order);

        if (($payload['status'] ?? null) === 'COMPLETE' && $amountMatches
            && $esewa->statusConfirmsPaid($order, $status)) {
            $orders->markPaid($order, $payload['transaction_code'] ?? ($status['ref_id'] ?? null), [
                'esewa_status' => $status['status'] ?? null,
            ]);

            return redirect()->route('orders.show', $order)
                ->with('success', 'Payment successful — your enrolment is confirmed.');
        }

        $orders->markFailed($order, ['esewa_callback_status' => $payload['status'] ?? null]);

        return redirect()->route('orders.show', $order)
            ->with('error', 'eSewa payment was not completed. You can retry checkout from the course page.');
    }

    public function esewaFailure(string $orderNumber, OrderService $orders): RedirectResponse
    {
        $order = Order::where('order_number', $orderNumber)->first();
        if ($order && ! $order->isPaid()) {
            $orders->markFailed($order, ['esewa_failure_redirect' => true]);

            return redirect()->route('orders.show', $order)
                ->with('error', 'eSewa payment was cancelled or failed. You can retry checkout from the course page.');
        }

        return redirect()->route('orders.index')->with('error', 'eSewa payment was cancelled or failed.');
    }

    public function khaltiReturn(Request $request, KhaltiService $khalti, OrderService $orders): RedirectResponse
    {
        $pidx = (string) $request->query('pidx', '');
        $order = $pidx !== ''
            ? Order::where('gateway_ref', $pidx)->where('payment_method', 'khalti')->first()
            : Order::where('order_number', (string) $request->query('purchase_order_id', ''))->first();

        if (! $order) {
            return redirect()->route('orders.index')->with('error', 'Payment order not found.');
        }
        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order)->with('success', 'Payment already confirmed.');
        }

        $lookup = $khalti->lookup($order->gateway_ref ?: $pidx);

        if ($khalti->lookupConfirmsPaid($order, $lookup)) {
            $orders->markPaid($order, $lookup['transaction_id'] ?? $order->gateway_ref, [
                'khalti_pidx' => $order->gateway_ref,
                'khalti_status' => $lookup['status'] ?? null,
            ]);

            return redirect()->route('orders.show', $order)
                ->with('success', 'Payment successful — your enrolment is confirmed.');
        }

        if (in_array($lookup['status'] ?? null, ['User canceled', 'Expired', 'Refunded'], true)) {
            $orders->markFailed($order, ['khalti_status' => $lookup['status']]);
        }

        return redirect()->route('orders.show', $order)
            ->with('error', 'Khalti payment was not completed. You can retry checkout from the course page.');
    }
}

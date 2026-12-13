<?php

namespace App\Services\Payments;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Order creation + the single, idempotent "mark paid" path used by
 * eSewa, Khalti, manual verification and free/100%-coupon checkout.
 */
class OrderService
{
    public function createOrder(User $user, Course $course, string $method, ?Coupon $coupon = null): Order
    {
        $amount = (float) $course->effective_price;
        $discount = $coupon ? $coupon->discountFor($amount) : 0.0;

        // Link an existing active enrolment when there is one.
        $enrolment = Enrolment::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->whereIn('status', Enrolment::ACTIVE_STATUSES)
            ->latest('id')->first();

        return Order::create([
            'user_id' => $user->id,
            'enrolment_id' => $enrolment?->id,
            'course_id' => $course->id,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
            'amount' => $amount,
            'discount' => $discount,
            'total' => round($amount - $discount, 2),
            'currency' => 'NPR',
            'status' => 'pending',
            'payment_method' => $method,
        ]);
    }

    /**
     * Mark an order paid exactly once: coupon usage counted once,
     * enrolment approved/created once. Safe to call on replayed
     * gateway callbacks. Returns true when this call transitioned it.
     */
    public function markPaid(Order $order, ?string $gatewayRef = null, array $meta = []): bool
    {
        return DB::transaction(function () use ($order, $gatewayRef, $meta) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'paid') {
                return false;
            }

            $locked->update([
                'status' => 'paid',
                'paid_at' => now(),
                'gateway_ref' => $gatewayRef ?? $locked->gateway_ref,
                'meta' => array_merge($locked->meta ?? [], $meta),
            ]);

            if ($locked->coupon_id) {
                Coupon::whereKey($locked->coupon_id)->increment('used_count');
            }

            $enrolment = $locked->enrolment_id
                ? Enrolment::find($locked->enrolment_id)
                : Enrolment::where('user_id', $locked->user_id)
                    ->where('course_id', $locked->course_id)
                    ->whereIn('status', Enrolment::ACTIVE_STATUSES)
                    ->latest('id')->first();

            if ($enrolment) {
                $enrolment->update([
                    'status' => 'approved',
                    'reviewed_at' => $enrolment->reviewed_at ?? now(),
                ]);
            } else {
                $enrolment = Enrolment::create([
                    'user_id' => $locked->user_id,
                    'course_id' => $locked->course_id,
                    'status' => 'approved',
                    'requested_at' => now(),
                    'reviewed_at' => now(),
                ]);
            }

            if ((int) $locked->enrolment_id !== (int) $enrolment->id) {
                $locked->update(['enrolment_id' => $enrolment->id]);
            }

            $order->refresh();

            return true;
        });
    }

    public function markFailed(Order $order, array $meta = []): void
    {
        if ($order->status === 'paid') {
            return; // never downgrade a paid order on a stray callback
        }
        $order->update([
            'status' => 'failed',
            'meta' => array_merge($order->meta ?? [], $meta),
        ]);
    }
}

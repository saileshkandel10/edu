<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Course;
use App\Services\Payments\EsewaService;
use App\Services\Payments\KhaltiService;
use App\Services\Payments\OrderService;
use App\Services\Payments\PaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(Request $request, Course $course): View|RedirectResponse
    {
        abort_unless($course->status === 'published', 404);
        $course->load(['teachers:id,name', 'programs:id,name,academic_level_id', 'semester:id,name,semester_number']);

        // Fees not published yet: no checkout, keep the WhatsApp path.
        if ($course->effective_price === null) {
            return redirect()->route('enrol.create', $course)
                ->with('success', 'Fees for this course are to be announced — request enrolment and the academy will confirm on WhatsApp.');
        }

        $coupon = null;
        $discount = 0.0;
        if ($request->filled('coupon')) {
            $coupon = Coupon::findByCode($request->string('coupon'));
            if ($coupon && ! $coupon->validationError($course)) {
                $discount = $coupon->discountFor((float) $course->effective_price);
            }
        }

        return view('student.checkout', [
            'course' => $course,
            'user' => $request->user(),
            'methods' => PaymentSettings::availableMethods(),
            'esewaConfigured' => PaymentSettings::esewaConfigured(),
            'khaltiConfigured' => PaymentSettings::khaltiConfigured(),
            'manualDetails' => PaymentSettings::manualDetails(),
            'coupon' => $coupon,
            'discount' => $discount,
            'total' => round((float) $course->effective_price - $discount, 2),
        ]);
    }

    public function store(Request $request, Course $course, OrderService $orders): mixed
    {
        abort_unless($course->status === 'published', 404);

        if ($course->effective_price === null) {
            return redirect()->route('enrol.create', $course)
                ->with('error', 'Fees for this course are to be announced — online checkout is not available yet.');
        }

        // Free course: instant approved enrolment, no order needed.
        if ((float) $course->effective_price <= 0) {
            return redirect()->route('enrol.create', $course);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:esewa,khalti,manual'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $method = $validated['payment_method'];
        if (! in_array($method, PaymentSettings::availableMethods(), true)) {
            return back()->withInput()
                ->with('error', 'That payment method is not configured yet. Please choose another method or contact the academy on WhatsApp.');
        }

        $coupon = null;
        if (! empty($validated['coupon_code'])) {
            $coupon = Coupon::findByCode($validated['coupon_code']);
            if (! $coupon) {
                return back()->withInput()->withErrors(['coupon_code' => 'This coupon code was not found.']);
            }
            if ($error = $coupon->validationError($course)) {
                return back()->withInput()->withErrors(['coupon_code' => $error]);
            }
        }

        // Already paid for this course? Don't charge twice.
        $alreadyPaid = $request->user()->orders()
            ->where('course_id', $course->id)->where('status', 'paid')->exists();
        if ($alreadyPaid) {
            return redirect()->route('my-courses')
                ->with('success', 'You have already paid for "'.$course->title.'".');
        }

        $order = $orders->createOrder($request->user(), $course, $method, $coupon);

        // 100% coupon: nothing to pay, unlock immediately.
        if ((float) $order->total <= 0) {
            $orders->markPaid($order, null, ['free_via_coupon' => true]);

            return redirect()->route('orders.show', $order)
                ->with('success', 'Coupon applied — enrolment confirmed, no payment needed.');
        }

        return match ($method) {
            'esewa' => view('payments.esewa-redirect', [
                'order' => $order,
                'formUrl' => app(EsewaService::class)->formUrl(),
                'fields' => app(EsewaService::class)->formFields($order),
            ]),
            'khalti' => $this->startKhalti($order, $orders),
            default => redirect()->route('orders.show', $order)
                ->with('success', 'Order created. Pay using the details below, then upload your receipt for verification.'),
        };
    }

    private function startKhalti($order, OrderService $orders): RedirectResponse
    {
        $result = app(KhaltiService::class)->initiate($order);

        if (! $result || empty($result['payment_url']) || empty($result['pidx'])) {
            $orders->markFailed($order, ['khalti_initiate_failed' => true]);

            return redirect()->route('orders.show', $order)
                ->with('error', 'Could not start the Khalti payment. Please try again or choose another method.');
        }

        $order->update(['gateway_ref' => $result['pidx']]);

        return redirect()->away($result['payment_url']);
    }
}

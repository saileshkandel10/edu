<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\PaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.orders.index', [
            'orders' => $request->user()->orders()->with('course:id,title,slug')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);
        $order->load(['course', 'user', 'enrolment']);

        return view('student.orders.show', [
            'order' => $order,
            'manualDetails' => PaymentSettings::manualDetails(),
        ]);
    }

    /** Printable invoice (browser print / save-as-PDF). */
    public function invoice(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);
        $order->load(['course', 'user']);

        return view('student.orders.invoice', ['order' => $order]);
    }

    /** Manual payment: student uploads a receipt for admin verification. */
    public function uploadReceipt(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->payment_method === 'manual', 404);
        abort_unless(in_array($order->status, ['pending', 'pending_verification', 'failed'], true), 422);

        $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        if ($order->receipt_path) {
            Storage::disk('local')->delete($order->receipt_path);
        }

        $path = $request->file('receipt')->store('receipts/'.$order->user_id, 'local');

        $order->update([
            'receipt_path' => $path,
            'status' => 'pending_verification',
        ]);

        return back()->with('success', 'Receipt uploaded. The academy will verify your payment and confirm your enrolment.');
    }

    /** Receipts are private: only the owning student or an admin. */
    public function receipt(Request $request, Order $order): StreamedResponse
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->receipt_path && Storage::disk('local')->exists($order->receipt_path), 404);

        return Storage::disk('local')->download($order->receipt_path);
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless(
            $request->user()->isAdmin() || (int) $order->user_id === (int) $request->user()->id,
            403
        );
    }
}

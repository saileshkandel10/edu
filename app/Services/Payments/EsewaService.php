<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * eSewa ePay v2 (official docs: https://developer.esewa.com.np/pages/Epay).
 *
 * Flow: signed form POST -> payer approves on eSewa -> redirect to
 * success_url with base64 JSON `data` (or failure_url). We verify the
 * callback signature AND the server-to-server status check API before
 * marking an order paid; the status API is authoritative.
 *
 * Signature: base64(HMAC-SHA256("total_amount=…,transaction_uuid=…,
 * product_code=…", secret_key)) — field order matters, and the signed
 * total_amount string must be exactly the posted string.
 */
class EsewaService
{
    public function formUrl(): string
    {
        return config('payments.esewa.form_url')
            ?: (config('payments.esewa.env') === 'production'
                ? 'https://epay.esewa.com.np/api/epay/main/v2/form'
                : 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
    }

    public function statusUrl(): string
    {
        return config('payments.esewa.status_url')
            ?: (config('payments.esewa.env') === 'production'
                ? 'https://esewa.com.np/api/epay/transaction/status/'
                : 'https://rc.esewa.com.np/api/epay/transaction/status/');
    }

    public function sign(array $fields, array $signedFieldNames): string
    {
        $message = collect($signedFieldNames)
            ->map(fn ($name) => $name.'='.($fields[$name] ?? ''))
            ->implode(',');

        return base64_encode(hash_hmac('sha256', $message, (string) config('payments.esewa.secret_key'), true));
    }

    /** Fields for the auto-submit form POST to eSewa. */
    public function formFields(Order $order): array
    {
        $total = $order->esewaAmountString();
        $fields = [
            'amount' => $total,
            'tax_amount' => '0',
            'total_amount' => $total,
            'transaction_uuid' => $order->order_number,
            'product_code' => (string) config('payments.esewa.product_code'),
            'product_service_charge' => '0',
            'product_delivery_charge' => '0',
            'success_url' => route('payments.esewa.success'),
            'failure_url' => route('payments.esewa.failure', $order->order_number),
            'signed_field_names' => 'total_amount,transaction_uuid,product_code',
        ];
        $fields['signature'] = $this->sign($fields, ['total_amount', 'transaction_uuid', 'product_code']);

        return $fields;
    }

    /**
     * Decode + verify the base64 callback payload.
     * Returns the decoded array, or null when missing/invalid signature.
     */
    public function decodeCallback(?string $data): ?array
    {
        if (! $data) {
            return null;
        }
        $json = base64_decode($data, true);
        $payload = $json ? json_decode($json, true) : null;
        if (! is_array($payload) || empty($payload['signature']) || empty($payload['signed_field_names'])) {
            return null;
        }

        $names = array_map('trim', explode(',', (string) $payload['signed_field_names']));
        $expected = $this->sign($payload, $names);

        return hash_equals($expected, (string) $payload['signature']) ? $payload : null;
    }

    /**
     * Server-to-server status check. Returns decoded response or null.
     * Only status COMPLETE (with matching amount) means paid.
     */
    public function checkStatus(Order $order): ?array
    {
        try {
            $response = Http::timeout(20)->get($this->statusUrl(), [
                'product_code' => config('payments.esewa.product_code'),
                'total_amount' => $order->esewaAmountString(),
                'transaction_uuid' => $order->order_number,
            ]);

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::warning('eSewa status check failed', ['order' => $order->order_number]);

            return null;
        }
    }

    public function statusConfirmsPaid(Order $order, ?array $status): bool
    {
        return is_array($status)
            && ($status['status'] ?? null) === 'COMPLETE'
            && ($status['transaction_uuid'] ?? $order->order_number) === $order->order_number
            && isset($status['total_amount'])
            && abs((float) $status['total_amount'] - (float) $order->total) < 0.01;
    }
}

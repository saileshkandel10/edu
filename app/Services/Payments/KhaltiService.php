<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Khalti ePayment / Web Checkout KPG-2
 * (official docs: https://docs.khalti.com/khalti-epayment/).
 *
 * Flow: server POST /epayment/initiate/ (amount in paisa, Authorization:
 * Key <secret>) -> redirect payer to payment_url -> return_url callback
 * -> server POST /epayment/lookup/ with pidx. Only lookup status
 * "Completed" (with matching total_amount) means paid; the callback
 * query string alone is never trusted.
 */
class KhaltiService
{
    public function baseUrl(): string
    {
        $base = config('payments.khalti.base_url')
            ?: (config('payments.khalti.env') === 'production'
                ? 'https://khalti.com/api/v2'
                : 'https://dev.khalti.com/api/v2');

        return rtrim($base, '/');
    }

    private function client()
    {
        return Http::timeout(20)
            ->withHeaders(['Authorization' => 'Key '.config('payments.khalti.secret_key')])
            ->acceptJson();
    }

    /** Initiate payment; returns decoded response (pidx, payment_url) or null. */
    public function initiate(Order $order): ?array
    {
        try {
            $response = $this->client()->post($this->baseUrl().'/epayment/initiate/', [
                'return_url' => route('payments.khalti.return'),
                'website_url' => url('/'),
                'amount' => $order->total_paisa,
                'purchase_order_id' => $order->order_number,
                'purchase_order_name' => $order->course?->title ?? 'Aarem course',
                'customer_info' => [
                    'name' => $order->user?->name,
                    'email' => $order->user?->email,
                    'phone' => $order->user?->phone,
                ],
            ]);

            return $response->successful() ? $response->json() : null;
        } catch (\Throwable $e) {
            Log::warning('Khalti initiate failed', ['order' => $order->order_number]);

            return null;
        }
    }

    /** Lookup by pidx; returns decoded response or null. */
    public function lookup(string $pidx): ?array
    {
        try {
            $response = $this->client()->post($this->baseUrl().'/epayment/lookup/', [
                'pidx' => $pidx,
            ]);

            // Khalti returns HTTP 400 for Expired / User canceled with a
            // JSON body — read it anyway so we can mark the order failed.
            return $response->json();
        } catch (\Throwable $e) {
            Log::warning('Khalti lookup failed');

            return null;
        }
    }

    public function lookupConfirmsPaid(Order $order, ?array $lookup): bool
    {
        return is_array($lookup)
            && ($lookup['status'] ?? null) === 'Completed'
            && isset($lookup['total_amount'])
            && (int) $lookup['total_amount'] === $order->total_paisa;
    }
}

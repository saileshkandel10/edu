<?php

namespace App\Services\Payments;

use App\Models\Setting;

/**
 * Which payment methods are usable right now.
 *
 * Gateway credentials come from env vars only (config/payments.php);
 * admin settings hold only enable toggles and manual-payment details
 * (bank/wallet numbers the academy wants students to pay into).
 */
class PaymentSettings
{
    public static function esewaConfigured(): bool
    {
        return filled(config('payments.esewa.product_code'))
            && filled(config('payments.esewa.secret_key'));
    }

    public static function khaltiConfigured(): bool
    {
        return filled(config('payments.khalti.secret_key'));
    }

    public static function esewaEnabled(): bool
    {
        return static::esewaConfigured()
            && Setting::get('payment_esewa_enabled', '1') !== '0';
    }

    public static function khaltiEnabled(): bool
    {
        return static::khaltiConfigured()
            && Setting::get('payment_khalti_enabled', '1') !== '0';
    }

    /** Manual details entered by the academy in admin settings. */
    public static function manualDetails(): array
    {
        return [
            'bank_name' => trim((string) Setting::get('manual_bank_name', '')),
            'account_name' => trim((string) Setting::get('manual_account_name', '')),
            'account_number' => trim((string) Setting::get('manual_account_number', '')),
            'esewa_id' => trim((string) Setting::get('manual_esewa_id', '')),
            'khalti_id' => trim((string) Setting::get('manual_khalti_id', '')),
            'instructions' => trim((string) Setting::get('manual_payment_instructions', '')),
        ];
    }

    public static function manualConfigured(): bool
    {
        $d = static::manualDetails();

        return ($d['bank_name'] !== '' && $d['account_number'] !== '')
            || $d['esewa_id'] !== ''
            || $d['khalti_id'] !== '';
    }

    public static function manualEnabled(): bool
    {
        return static::manualConfigured()
            && Setting::get('payment_manual_enabled', '1') !== '0';
    }

    /** @return string[] method keys available at checkout */
    public static function availableMethods(): array
    {
        return array_values(array_filter([
            static::esewaEnabled() ? 'esewa' : null,
            static::khaltiEnabled() ? 'khalti' : null,
            static::manualEnabled() ? 'manual' : null,
        ]));
    }
}

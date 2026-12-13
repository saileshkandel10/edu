<?php

/*
|--------------------------------------------------------------------------
| Nepal payments (Batch 5) — eSewa ePay v2 + Khalti ePayment + manual
|--------------------------------------------------------------------------
| Credentials come ONLY from environment variables. Nothing secret is
| stored in the database or shown in admin (admin only sees
| configured / not-configured status). When credentials are missing the
| gateway is disabled and checkout shows an honest "not configured"
| state instead of a broken button.
|
| Official docs:
|  - eSewa ePay v2: https://developer.esewa.com.np/pages/Epay
|  - Khalti ePayment (KPG-2): https://docs.khalti.com/khalti-epayment/
| Sandbox values are documented in .env.example (public test values).
*/

return [
    'esewa' => [
        // sandbox | production
        'env' => env('ESEWA_ENV', 'sandbox'),
        'product_code' => env('ESEWA_PRODUCT_CODE'),
        'secret_key' => env('ESEWA_SECRET_KEY'),
        'form_url' => env('ESEWA_FORM_URL'),       // override; default by env
        'status_url' => env('ESEWA_STATUS_URL'),   // override; default by env
    ],

    'khalti' => [
        // sandbox | production
        'env' => env('KHALTI_ENV', 'sandbox'),
        'secret_key' => env('KHALTI_SECRET_KEY'),
        'base_url' => env('KHALTI_BASE_URL'),      // override; default by env
    ],
];

<?php

/*
|--------------------------------------------------------------------------
| Analytics / Search Console (Batch 9, env-gated)
|--------------------------------------------------------------------------
| Nothing renders unless these env vars are set in production.
| GA_MEASUREMENT_ID: Google Analytics 4 id, e.g. G-XXXXXXXXXX
| GOOGLE_SITE_VERIFICATION: Search Console HTML-tag verification token
*/

return [
    'ga_measurement_id' => env('GA_MEASUREMENT_ID'),
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
];

<?php

/*
|--------------------------------------------------------------------------
| Vercel serverless entry point
|--------------------------------------------------------------------------
|
| Vercel only allows function entry points inside the `api` directory, so
| this file forwards every request to Laravel's normal front controller.
|
| On Vercel the deployment filesystem is read-only except /tmp, and each
| request may run on a fresh instance. Before Laravel boots we therefore
| point every writable cache at /tmp and pick drivers that need no local
| disk. These are only defaults: any value set in the Vercel project's
| Environment Variables wins. Locally and on cPanel (no VERCEL env var)
| nothing here changes behaviour.
|
*/

if (getenv('VERCEL')) {
    $serverlessDefaults = [
        // Bootstrap caches + compiled Blade views must live in /tmp.
        'APP_CONFIG_CACHE' => '/tmp/config.php',
        'APP_EVENTS_CACHE' => '/tmp/events.php',
        'APP_PACKAGES_CACHE' => '/tmp/packages.php',
        'APP_ROUTES_CACHE' => '/tmp/routes.php',
        'APP_SERVICES_CACHE' => '/tmp/services.php',
        'VIEW_COMPILED_PATH' => '/tmp/views',
        // Logs go to Vercel's runtime logs, not a file.
        'LOG_CHANNEL' => 'stderr',
        // Sessions/cache in the external database (tables already exist
        // via the default Laravel migrations) so admin login and the
        // enquiry rate limiter work across serverless instances.
        // Cookie sessions / array cache are the no-database alternative,
        // but cookie sessions can exceed header limits and array cache
        // is per-instance only.
        'SESSION_DRIVER' => 'database',
        'CACHE_STORE' => 'database',
        // No queue workers on Vercel; run jobs inline.
        'QUEUE_CONNECTION' => 'sync',
    ];

    foreach ($serverlessDefaults as $key => $value) {
        if (! getenv($key)) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    foreach (['/tmp/views'] as $dir) {
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }
}

// Forward Vercel requests to Laravel's normal front controller.
require __DIR__.'/../public/index.php';

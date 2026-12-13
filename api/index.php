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

    // Batch 9 guard: never expose stack traces in production, even
    // if APP_DEBUG was set true by mistake in the dashboard.
    if (getenv('APP_ENV') === 'production') {
        putenv('APP_DEBUG=false');
        $_ENV['APP_DEBUG'] = 'false';
        $_SERVER['APP_DEBUG'] = 'false';
    }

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

    /*
    |----------------------------------------------------------------------
    | TEMPORARY self-contained database fallback
    |----------------------------------------------------------------------
    |
    | Vercel has no database of its own. Until an external database
    | (Neon Postgres / external MySQL) is configured, seed a throwaway
    | SQLite database in /tmp from database/vercel-seed.sql on cold
    | start so the site runs at all. This is EPHEMERAL: /tmp resets on
    | cold starts and differs per instance, so enquiries, admin edits
    | and uploads do NOT persist. Setting DB_HOST or DATABASE_URL in
    | the Vercel Environment Variables disables this fallback entirely
    | and the external database is used instead — do that for real use.
    |
    */
    $hasExternalDb = getenv('DB_HOST') || getenv('DATABASE_URL');

    if (! $hasExternalDb) {
        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => '/tmp/aarem.sqlite'] as $key => $value) {
            if (! getenv($key)) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        $sqlitePath = getenv('DB_DATABASE') ?: '/tmp/aarem.sqlite';

        try {
            if (! file_exists($sqlitePath) || filesize($sqlitePath) === 0) {
                $seedSql = file_get_contents(__DIR__.'/../database/vercel-seed.sql');
                // Build in a temp file, then rename, so a concurrent
                // request never sees a half-seeded database.
                $tmpPath = $sqlitePath.'.tmp.'.getmypid();
                $pdo = new PDO('sqlite:'.$tmpPath);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec($seedSql);
                $pdo = null;
                rename($tmpPath, $sqlitePath);
            }

            // Admin user comes only from Vercel Environment Variables;
            // no credentials are committed in the seed dump.
            $adminEmail = getenv('ADMIN_EMAIL');
            $adminPassword = getenv('ADMIN_PASSWORD');

            if ($adminEmail && $adminPassword) {
                $pdo = new PDO('sqlite:'.$sqlitePath);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $adminCount = (int) $pdo
                    ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
                    ->fetchColumn();

                if ($adminCount === 0) {
                    $now = gmdate('Y-m-d H:i:s');
                    $stmt = $pdo->prepare(
                        'INSERT INTO users (name, email, email_verified_at, password, role, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        getenv('ADMIN_NAME') ?: 'Aarem Admin',
                        $adminEmail,
                        $now,
                        password_hash($adminPassword, PASSWORD_BCRYPT),
                        'admin',
                        $now,
                        $now,
                    ]);
                }

                $pdo = null;
            }
        } catch (Throwable $e) {
            error_log('[aarem-vercel-fallback] '.$e->getMessage());
        }
    }
}

// Forward Vercel requests to Laravel's normal front controller.
require __DIR__.'/../public/index.php';

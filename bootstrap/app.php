<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EnsureStudent;
use App\Http\Middleware\EnsureTeacher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Vercel's proxy, trust X-Forwarded-* so generated URLs
        // use https and the real client IP (rate limiting) is seen.
        // Locally and on cPanel (no VERCEL env var) proxies stay untrusted.
        if (env('VERCEL')) {
            $middleware->trustProxies(at: '*');
        }

        // Batch 9: security headers on all web responses.
        $middleware->web(append: [SecurityHeaders::class]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'student' => EnsureStudent::class,
            'teacher' => EnsureTeacher::class,
        ]);

        // Already-signed-in users hitting guest pages go to their home.
        $middleware->redirectUsersTo(
            fn (Request $request) => match (true) {
                (bool) $request->user()?->isAdmin() => route('admin.dashboard'),
                (bool) $request->user()?->isTeacher() => route('teacher.dashboard'),
                default => route('dashboard'),
            }
        );

        // Guests hitting /admin/* go to the admin login, not the public one.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('admin', 'admin/*')
                ? route('admin.login')
                : route('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

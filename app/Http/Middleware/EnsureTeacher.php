<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Teacher area (Batch 8): teachers only.
 * Admins are sent to their own panel (no preview impersonation);
 * students and teacher accounts without a linked profile get 403.
 */
class EnsureTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        abort_unless($user->isTeacher(), 403, 'This area is for teachers only.');
        abort_unless($user->teacherProfile, 403,
            'Your login is not linked to a teacher profile yet. Please ask the academy admin to link it.');

        return $next($request);
    }
}

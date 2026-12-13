<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register', [
            'programs' => StudentProfile::programs(),
            'universities' => User::UNIVERSITIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Honeypot: bots fill the hidden "website" field; pretend success.
        if (filled($request->input('website'))) {
            return redirect()->route('dashboard')
                ->with('success', 'Welcome to Aarem! Your student account is ready.');
        }

        $validated = StudentProfile::normalize($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            ...StudentProfile::rules(),
        ]));

        $user = User::create([
            ...$validated,
            'role' => 'student',
        ]);

        // Verification email only when real SMTP is configured; the
        // dashboard/enrolment are NOT blocked on verification (Batch 4).
        if (StudentProfile::mailConfigured()) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Welcome to Aarem, '.$user->name.'! Your student account is ready — request enrolment in a course to get started.');
    }
}

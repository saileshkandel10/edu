<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\StudentProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('student.profile', [
            'user' => $request->user()->load('program.academicLevel'),
            'programs' => StudentProfile::programs(),
            'universities' => User::UNIVERSITIES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = StudentProfile::normalize($request->validate([
            'name' => ['required', 'string', 'max:100'],
            ...StudentProfile::rules(),
        ]));

        $request->user()->update($validated);

        return back()->with('success', 'Your profile has been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return back()->with('success', 'Your password has been changed.');
    }
}

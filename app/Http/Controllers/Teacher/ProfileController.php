<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Support\TeacherAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Batch 8 — teacher public-profile self-edit + password change. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());

        return view('teacher.profile', ['teacher' => $teacher, 'user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'experience' => ['nullable', 'string', 'max:255'],
            'subjects_text' => ['nullable', 'string', 'max:255'],
            'levels_text' => ['nullable', 'string', 'max:255'],
            'philosophy' => ['nullable', 'string'],
            'bio' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'youtube_url' => ['nullable', 'url', 'max:500'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('teachers', 'public');
            if ($teacher->photo && ! str_starts_with($teacher->photo, 'images/')
                && Storage::disk('public')->exists($teacher->photo)) {
                Storage::disk('public')->delete($teacher->photo);
            }
        } else {
            unset($data['photo']);
        }

        // Slug/status/featured/revenue share stay admin-managed.
        $teacher->update($data);
        $request->user()->update(['name' => $data['name']]);

        return back()->with('success', 'Profile saved. Your public teacher page is updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        TeacherAccess::profile($request->user());
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Password changed.');
    }
}

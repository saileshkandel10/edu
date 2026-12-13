<?php

namespace App\Http\Controllers\Admin;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeacherController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Teacher::class,
            'route' => 'admin.teachers',
            'singular' => 'Teacher',
            'plural' => 'Teachers',
            'slug_from' => 'name',
            'search' => ['name', 'slug', 'subjects_text'],
            'columns' => [
                'Name' => 'name',
                'Subjects' => 'subjects_text',
                'Programs' => 'levels_text',
                'Featured' => 'bool:featured',
                'Login' => 'login_status_label',
                'Revenue share' => 'revenue_share_label',
                'Status' => 'badge:status',
            ],
            'fields' => [
                'name' => [
                    'label' => 'Name',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'slug' => [
                    'label' => 'Slug (leave blank to auto-generate)',
                    'type' => 'slug',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'photo' => [
                    'label' => 'Photo',
                    'type' => 'image',
                    'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
                    'folder' => 'teachers',
                ],
                'qualification' => [
                    'label' => 'Qualification',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'experience' => [
                    'label' => 'Experience',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'subjects_text' => [
                    'label' => 'Subjects taught',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'levels_text' => [
                    'label' => 'Levels / programs taught',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'philosophy' => [
                    'label' => 'Teaching philosophy',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
                ],
                'bio' => [
                    'label' => 'Introduction / bio',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
                ],
                'email' => [
                    'label' => 'Email',
                    'type' => 'email',
                    'rules' => ['nullable', 'email', 'max:255'],
                ],
                'phone' => [
                    'label' => 'Phone',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:30'],
                ],
                'featured' => [
                    'label' => 'Featured',
                    'type' => 'checkbox',
                    'rules' => ['nullable', 'boolean'],
                ],
                'sort_order' => [
                    'label' => 'Sort order',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:0'],
                ],
                'revenue_share_percent' => [
                    'label' => 'Revenue share % (blank = not configured)',
                    'type' => 'decimal',
                    'rules' => ['nullable', 'numeric', 'min:0', 'max:100'],
                    'help' => 'Teacher earnings estimate = paid orders for their courses × this %. Record-only; payouts are handled by the academy outside the system.',
                ],
                'facebook_url' => [
                    'label' => 'Facebook URL',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'youtube_url' => [
                    'label' => 'YouTube URL',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'linkedin_url' => [
                    'label' => 'LinkedIn URL',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'website_url' => [
                    'label' => 'Website URL',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'status' => [
                    'label' => 'Status',
                    'type' => 'select',
                    'rules' => ['required', 'in:published,draft,archived'],
                    'options' => [
                        'published' => 'Published',
                        'draft' => 'Draft',
                        'archived' => 'Archived',
                    ],
                ],
            ],
            'with' => ['user:id,name,email,role'],
            'row_actions' => [['Login', 'admin.teachers.login']],
        ];
    }

    /** Batch 8 — create/link/reset the login account for a teacher profile. */
    public function loginForm(Teacher $teacher): View
    {
        $teacher->load('user:id,name,email,role');

        return view('admin.teachers.login', compact('teacher'));
    }

    public function saveLogin(Request $request, Teacher $teacher): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($teacher->user_id)],
            'password' => [$teacher->user_id ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($teacher->user) {
            $teacher->user->update([
                'name' => $teacher->name,
                'email' => $data['email'],
                'role' => 'teacher',
                ...(! empty($data['password']) ? ['password' => Hash::make($data['password'])] : []),
            ]);
            $message = 'Teacher login updated for '.$teacher->name.'.';
        } else {
            $user = User::create([
                'name' => $teacher->name,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'teacher',
                'email_verified_at' => now(),
            ]);
            $teacher->update(['user_id' => $user->id]);
            $message = 'Teacher login created for '.$teacher->name.'. Share the email and password with them securely; they sign in at /login.';
        }

        return redirect()->route('admin.teachers.login', $teacher)->with('success', $message);
    }

    /** Unlink (does not delete the user account or the profile). */
    public function unlinkLogin(Teacher $teacher): RedirectResponse
    {
        $teacher->update(['user_id' => null]);

        return redirect()->route('admin.teachers.login', $teacher)
            ->with('success', 'Login unlinked from '.$teacher->name.'. The user account still exists but has no teacher profile.');
    }
}

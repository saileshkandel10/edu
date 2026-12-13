<?php

namespace App\Http\Controllers\Admin;

use App\Models\Teacher;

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
                    'rules' => ['nullable', 'image', 'max:4096'],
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
        ];
    }
}

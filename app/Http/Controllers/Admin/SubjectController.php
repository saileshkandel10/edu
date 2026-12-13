<?php

namespace App\Http\Controllers\Admin;

use App\Models\Subject;

class SubjectController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Subject::class,
            'route' => 'admin.subjects',
            'singular' => 'Subject',
            'plural' => 'Subjects',
            'slug_from' => 'name',
            'search' => ['name', 'slug'],
            'columns' => [
                'Name' => 'name',
                'Icon' => 'icon',
                'Status' => 'badge:status',
                'Sort' => 'sort_order',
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
                'icon' => [
                    'label' => 'Icon',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:50'],
                ],
                'description' => [
                    'label' => 'Description',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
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

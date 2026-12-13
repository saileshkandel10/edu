<?php

namespace App\Http\Controllers\Admin;

use App\Models\AcademicLevel;

class AcademicLevelController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => AcademicLevel::class,
            'route' => 'admin.levels',
            'singular' => 'Academic Level',
            'plural' => 'Academic Levels',
            'slug_from' => 'name',
            'search' => ['name', 'slug'],
            'columns' => [
                'Name' => 'name',
                'Programs included' => 'range_label',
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
                'range_label' => [
                    'label' => 'Programs included (e.g. BBA · BBM · BIM · BBS)',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'description' => [
                    'label' => 'Description',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
                ],
                'image' => [
                    'label' => 'Image',
                    'type' => 'image',
                    'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
                    'folder' => 'levels',
                ],
                'icon' => [
                    'label' => 'Icon',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:50'],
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

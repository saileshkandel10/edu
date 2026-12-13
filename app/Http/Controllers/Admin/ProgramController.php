<?php

namespace App\Http\Controllers\Admin;

use App\Models\AcademicLevel;
use App\Models\Program;

class ProgramController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Program::class,
            'route' => 'admin.programs',
            'singular' => 'Program',
            'plural' => 'Programs',
            'slug_from' => 'name',
            'search' => ['name', 'slug'],
            'columns' => [
                'Name' => 'name',
                'Degree level' => 'academicLevel.name',
                'Status' => 'badge:status',
                'Sort' => 'sort_order',
            ],
            'fields' => [
                'academic_level_id' => [
                    'label' => 'Degree level',
                    'type' => 'select_model',
                    'rules' => ['required', 'exists:academic_levels,id'],
                    'model' => AcademicLevel::class,
                ],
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
                'description' => [
                    'label' => 'Description',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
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
            'with' => ['academicLevel'],
        ];
    }
}
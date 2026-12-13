<?php

namespace App\Http\Controllers\Admin;

use App\Models\Semester;
use App\Models\AcademicLevel;

class SemesterController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Semester::class,
            'route' => 'admin.semesters',
            'singular' => 'Semester',
            'plural' => 'Semesters',
            'slug_from' => 'name',
            'search' => ['name', 'slug'],
            'columns' => [
                'Name' => 'name',
                'Degree level' => 'academicLevel.name',
                'Number' => 'semester_number',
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
                    'label' => 'Name (e.g. 1st Semester)',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'semester_number' => [
                    'label' => 'Semester number',
                    'type' => 'number',
                    'rules' => ['required', 'integer', 'min:1', 'max:8'],
                ],
                'slug' => [
                    'label' => 'Slug (leave blank to auto-generate)',
                    'type' => 'slug',
                    'rules' => ['nullable', 'string', 'max:255'],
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

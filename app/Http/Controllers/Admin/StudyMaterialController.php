<?php

namespace App\Http\Controllers\Admin;

use App\Models\StudyMaterial;
use App\Models\AcademicLevel;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Subject;

class StudyMaterialController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => StudyMaterial::class,
            'route' => 'admin.materials',
            'singular' => 'Study Material',
            'plural' => 'Study Materials',
            'slug_from' => 'title',
            'search' => ['title', 'slug', 'category'],
            'columns' => [
                'Title' => 'title',
                'Category' => 'badge:category',
                'Program' => 'program.name',
                'Semester' => 'semester.name',
                'Subject' => 'subject.name',
                'Free' => 'bool:is_free',
                'Status' => 'badge:status',
            ],
            'fields' => [
                'title' => [
                    'label' => 'Title',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'slug' => [
                    'label' => 'Slug (leave blank to auto-generate)',
                    'type' => 'slug',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'category' => [
                    'label' => 'Category',
                    'type' => 'select',
                    'rules' => ['required', 'in:notes,model-questions,previous-year,syllabus,worksheet,other'],
                    'options' => [
                        'notes' => 'Chapter-wise Notes',
                        'model-questions' => 'Model Questions',
                        'previous-year' => 'Previous Year Questions',
                        'syllabus' => 'Syllabus',
                        'worksheet' => 'Worksheet',
                        'other' => 'Other',
                    ],
                ],
                'academic_level_id' => [
                    'label' => 'Degree level',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:academic_levels,id'],
                    'model' => AcademicLevel::class,
                ],
                'program_id' => [
                    'label' => 'Program',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:programs,id'],
                    'model' => Program::class,
                ],
                'semester_id' => [
                    'label' => 'Semester',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:semesters,id'],
                    'model' => Semester::class,
                    'option_label' => 'admin_label',
                ],
                'subject_id' => [
                    'label' => 'Subject',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:subjects,id'],
                    'model' => Subject::class,
                ],
                'label' => [
                    'label' => 'Label',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'description' => [
                    'label' => 'Description',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
                ],
                'file_path' => [
                    'label' => 'PDF file',
                    'type' => 'file',
                    'rules' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
                    'folder' => 'materials',
                ],
                'external_url' => [
                    'label' => 'External URL',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'is_free' => [
                    'label' => 'Free material',
                    'type' => 'checkbox',
                    'rules' => ['nullable', 'boolean'],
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
            'with' => ['program', 'semester', 'subject'],
        ];
    }
}

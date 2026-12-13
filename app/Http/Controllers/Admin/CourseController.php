<?php

namespace App\Http\Controllers\Admin;

use App\Models\Course;
use App\Models\AcademicLevel;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;

class CourseController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Course::class,
            'route' => 'admin.courses',
            'singular' => 'Course',
            'plural' => 'Courses',
            'slug_from' => 'title',
            'search' => ['title', 'slug'],
            'columns' => [
                'Title' => 'title',
                'Semester' => 'semester.name',
                'Subject' => 'subject.name',
                'Type' => 'badge:type',
                'Price' => 'money:price',
                'Featured' => 'bool:featured',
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
                'subtitle' => [
                    'label' => 'Subtitle',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'academic_level_id' => [
                    'label' => 'Degree level (blank = both levels)',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:academic_levels,id'],
                    'model' => AcademicLevel::class,
                ],
                'semester_id' => [
                    'label' => 'Semester (blank = all semesters)',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:semesters,id'],
                    'model' => Semester::class,
                    'option_label' => 'admin_label',
                ],
                'programs' => [
                    'label' => 'Programs',
                    'type' => 'multiselect_model',
                    'rules' => ['nullable', 'array'],
                    'model' => Program::class,
                    'relation' => 'programs',
                ],
                'subject_id' => [
                    'label' => 'Subject',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:subjects,id'],
                    'model' => Subject::class,
                ],
                'teachers' => [
                    'label' => 'Teachers',
                    'type' => 'multiselect_model',
                    'rules' => ['nullable', 'array'],
                    'model' => Teacher::class,
                    'relation' => 'teachers',
                ],
                'type' => [
                    'label' => 'Course type',
                    'type' => 'select',
                    'rules' => ['required', 'in:live,recorded,both'],
                    'options' => [
                        'live' => 'Live',
                        'recorded' => 'Recorded',
                        'both' => 'Live + Recorded',
                    ],
                ],
                'price' => [
                    'label' => 'Price (NPR, blank = to be announced)',
                    'type' => 'decimal',
                    'rules' => ['nullable', 'numeric', 'min:0'],
                ],
                'discount_price' => [
                    'label' => 'Discount price (NPR)',
                    'type' => 'decimal',
                    'rules' => ['nullable', 'numeric', 'min:0'],
                ],
                'thumbnail' => [
                    'label' => 'Thumbnail',
                    'type' => 'image',
                    'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
                    'folder' => 'courses',
                ],
                'lessons_count' => [
                    'label' => 'Lesson count',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:0'],
                ],
                'duration_text' => [
                    'label' => 'Duration',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'description' => [
                    'label' => 'Description',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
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
            'with' => ['semester', 'subject', 'programs'],
        ];
    }
}

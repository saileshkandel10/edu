<?php

namespace App\Http\Controllers\Admin;

use App\Models\Chapter;
use App\Models\Course;

class ChapterController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Chapter::class,
            'route' => 'admin.chapters',
            'singular' => 'Chapter',
            'plural' => 'Chapters',
            'slug_from' => 'title',
            'search' => ['title', 'slug'],
            'columns' => [
                'Title' => 'title',
                'Course' => 'course.title',
                'Status' => 'badge:status',
                'Sort' => 'sort_order',
            ],
            'fields' => [
                'course_id' => [
                    'label' => 'Course',
                    'type' => 'select_model',
                    'rules' => ['required', 'exists:courses,id'],
                    'model' => Course::class,
                    'option_label' => 'title',
                ],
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
            'with' => ['course'],
        ];
    }
}

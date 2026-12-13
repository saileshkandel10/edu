<?php

namespace App\Http\Controllers\Admin;

use App\Models\Lesson;
use App\Models\Chapter;

class LessonController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Lesson::class,
            'route' => 'admin.lessons',
            'singular' => 'Lesson',
            'plural' => 'Lessons',
            'slug_from' => 'title',
            'search' => ['title', 'slug'],
            'columns' => [
                'Title' => 'title',
                'Chapter' => 'chapter.title',
                'Free preview' => 'bool:is_free_preview',
                'Status' => 'badge:status',
                'Sort' => 'sort_order',
            ],
            'fields' => [
                'chapter_id' => [
                    'label' => 'Chapter',
                    'type' => 'select_model',
                    'rules' => ['required', 'exists:chapters,id'],
                    'model' => Chapter::class,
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
                'video_url' => [
                    'label' => 'Video URL — YouTube unlisted / Vimeo / Bunny / MP4 (private, enrolled only)',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'notes_path' => [
                    'label' => 'Notes PDF (private — enrolled students only)',
                    'type' => 'file',
                    'rules' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
                    'folder' => 'lesson-notes',
                    'disk' => 'local',
                ],
                'duration_minutes' => [
                    'label' => 'Duration (minutes)',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:0'],
                ],
                'is_free_preview' => [
                    'label' => 'Free preview',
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
            'with' => ['chapter'],
        ];
    }
}

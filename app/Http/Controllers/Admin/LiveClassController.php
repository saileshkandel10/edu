<?php

namespace App\Http\Controllers\Admin;

use App\Models\LiveClass;
use App\Models\Course;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;

class LiveClassController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => LiveClass::class,
            'route' => 'admin.live-classes',
            'singular' => 'Live Class',
            'plural' => 'Live Classes',
            'slug_from' => 'title',
            'search' => ['title', 'topic'],
            'columns' => [
                'Title' => 'title',
                'Program' => 'program.name',
                'Semester' => 'semester.name',
                'Subject' => 'subject.name',
                'Schedule' => 'schedule_label',
                'Featured' => 'bool:featured',
                'Status' => 'badge:status',
            ],
            'fields' => [
                'title' => [
                    'label' => 'Title',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'topic' => [
                    'label' => 'Topic',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'course_id' => [
                    'label' => 'Course',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:courses,id'],
                    'model' => Course::class,
                    'option_label' => 'title',
                ],
                'teacher_id' => [
                    'label' => 'Teacher',
                    'type' => 'select_model',
                    'rules' => ['nullable', 'exists:teachers,id'],
                    'model' => Teacher::class,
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
                'starts_at' => [
                    'label' => 'Date & time (blank = schedule to be announced)',
                    'type' => 'datetime',
                    'rules' => ['nullable', 'date'],
                ],
                'duration_minutes' => [
                    'label' => 'Duration (minutes)',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:0'],
                ],
                'meeting_link' => [
                    'label' => 'Meeting link (private — enrolled students only, never public)',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
                ],
                'recording_url' => [
                    'label' => 'Recording URL',
                    'type' => 'url',
                    'rules' => ['nullable', 'url', 'max:500'],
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
                    'rules' => ['required', 'in:draft,scheduled,completed,cancelled'],
                    'options' => [
                        'draft' => 'Draft',
                        'scheduled' => 'Scheduled',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ],
                ],
            ],
            'with' => ['program', 'semester', 'subject', 'teacher', 'course'],
        ];
    }
}

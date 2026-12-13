<?php

namespace App\Http\Controllers\Admin;

use App\Models\Faq;

class FaqController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Faq::class,
            'route' => 'admin.faqs',
            'singular' => 'FAQ',
            'plural' => 'FAQs',
            'slug_from' => 'question',
            'search' => ['question', 'answer'],
            'columns' => [
                'Question' => 'question',
                'Category' => 'category',
                'Status' => 'badge:status',
                'Sort' => 'sort_order',
            ],
            'fields' => [
                'question' => [
                    'label' => 'Question',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:500'],
                ],
                'answer' => [
                    'label' => 'Answer',
                    'type' => 'textarea',
                    'rules' => ['required', 'string'],
                ],
                'category' => [
                    'label' => 'Category',
                    'type' => 'text',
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
        ];
    }
}

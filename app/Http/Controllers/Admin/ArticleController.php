<?php

namespace App\Http\Controllers\Admin;

use App\Models\Article;

class ArticleController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Article::class,
            'route' => 'admin.articles',
            'singular' => 'Article',
            'plural' => 'Articles',
            'slug_from' => 'title',
            'search' => ['title', 'slug', 'category'],
            'columns' => [
                'Title' => 'title',
                'Category' => 'category',
                'Published' => 'date:published_at',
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
                'category' => [
                    'label' => 'Category',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'author_name' => [
                    'label' => 'Author',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'excerpt' => [
                    'label' => 'Excerpt',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
                ],
                'body' => [
                    'label' => 'Body',
                    'type' => 'textarea',
                    'rules' => ['nullable', 'string'],
                ],
                'image' => [
                    'label' => 'Image',
                    'type' => 'image',
                    'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
                    'folder' => 'articles',
                ],
                'published_at' => [
                    'label' => 'Published date (blank = to be announced)',
                    'type' => 'datetime',
                    'rules' => ['nullable', 'date'],
                ],
                'featured' => [
                    'label' => 'Featured',
                    'type' => 'checkbox',
                    'rules' => ['nullable', 'boolean'],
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

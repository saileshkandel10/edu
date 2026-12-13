<?php

namespace App\Http\Controllers\Admin;

use App\Models\Testimonial;

class TestimonialController extends CrudController
{
    protected function config(): array
    {
        return [
            'model' => Testimonial::class,
            'route' => 'admin.testimonials',
            'singular' => 'Testimonial',
            'plural' => 'Testimonials',
            'slug_from' => 'name',
            'search' => ['name', 'quote'],
            'columns' => [
                'Name' => 'name',
                'Program / role' => 'program_label',
                'Featured' => 'bool:featured',
                'Status' => 'badge:status',
                'Sort' => 'sort_order',
            ],
            'fields' => [
                'name' => [
                    'label' => 'Name',
                    'type' => 'text',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'program_label' => [
                    'label' => 'Program / role label (e.g. MBS 2nd Semester)',
                    'type' => 'text',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'quote' => [
                    'label' => 'Feedback',
                    'type' => 'textarea',
                    'rules' => ['required', 'string'],
                ],
                'photo' => [
                    'label' => 'Photo',
                    'type' => 'image',
                    'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
                    'folder' => 'testimonials',
                ],
                'rating' => [
                    'label' => 'Rating (1–5, optional)',
                    'type' => 'number',
                    'rules' => ['nullable', 'integer', 'min:1', 'max:5'],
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
                    'rules' => ['required', 'in:pending,approved,hidden'],
                    'options' => [
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'hidden' => 'Hidden',
                    ],
                ],
            ],
        ];
    }
}

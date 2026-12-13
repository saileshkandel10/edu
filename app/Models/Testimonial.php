<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasFactory;

    protected $table = 'testimonials';

    protected $fillable = ['name','program_label','quote','photo','rating','featured','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    protected $casts = ['featured' => 'boolean'];
}

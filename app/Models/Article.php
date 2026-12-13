<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use HasFactory;

    protected $table = 'articles';

    protected $fillable = ['title','slug','category','author_name','excerpt','body','image','published_at','featured','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function getDateLabelAttribute(): string
    {
        return $this->published_at
            ? $this->published_at->copy()->timezone('Asia/Kathmandu')->format('d M Y')
            : 'Date to be announced';
    }

    use SoftDeletes;
    protected $casts = ['featured' => 'boolean', 'published_at' => 'datetime'];
}

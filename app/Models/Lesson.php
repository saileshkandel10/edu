<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $table = 'lessons';

    protected $fillable = ['chapter_id','title','slug','description','video_url','notes_path','duration_minutes','is_free_preview','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    protected $hidden = ['video_url', 'notes_path'];
    protected $casts = ['is_free_preview' => 'boolean'];
    public function progress() { return $this->hasMany(LessonProgress::class); }
    public function chapter() { return $this->belongsTo(Chapter::class); }
}

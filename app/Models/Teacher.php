<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use HasFactory;

    protected $table = 'teachers';

    protected $fillable = ['user_id','name','slug','photo','qualification','experience','subjects_text','levels_text','philosophy','bio','email','phone','featured','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    use SoftDeletes;
    protected $casts = ['featured' => 'boolean'];
    public function user() { return $this->belongsTo(User::class); }
    public function courses() { return $this->belongsToMany(Course::class, 'course_teacher')->withTimestamps(); }
    public function liveClasses() { return $this->hasMany(LiveClass::class); }
}

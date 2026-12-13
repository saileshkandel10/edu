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

    protected $fillable = ['user_id','name','slug','photo','qualification','experience','subjects_text','levels_text','philosophy','bio','email','phone','featured','sort_order','status','revenue_share_percent','facebook_url','youtube_url','linkedin_url','website_url'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    use SoftDeletes;
    protected $casts = ['featured' => 'boolean', 'revenue_share_percent' => 'decimal:2'];
    public function user() { return $this->belongsTo(User::class); }
    public function courses() { return $this->belongsToMany(Course::class, 'course_teacher')->withTimestamps(); }
    public function liveClasses() { return $this->hasMany(LiveClass::class); }
    public function materials() { return $this->hasMany(StudyMaterial::class); }

    /** Login link status for admin lists. */
    public function getLoginStatusLabelAttribute(): string
    {
        return $this->user_id ? 'Login linked' : 'No login';
    }

    public function getRevenueShareLabelAttribute(): string
    {
        return $this->revenue_share_percent === null
            ? 'Not configured'
            : rtrim(rtrim(number_format((float) $this->revenue_share_percent, 2), '0'), '.').'%';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Degree program (BBA, BBM, BIM, BBS, MBA, MBS) belonging to a degree
 * level. Replaces the old +2 stream concept in the 2026-12-13 pivot.
 */
class Program extends Model
{
    use HasFactory;

    protected $table = 'programs';

    protected $fillable = ['academic_level_id','name','slug','description','icon','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function academicLevel() { return $this->belongsTo(AcademicLevel::class); }
    public function subjects() { return $this->belongsToMany(Subject::class, 'program_subject')->withTimestamps(); }
    public function courses() { return $this->belongsToMany(Course::class, 'course_program')->withTimestamps(); }
}

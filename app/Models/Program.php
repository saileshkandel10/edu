<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Program belonging to an academic level: Class 8-12 (Secondary/SEE,
 * Higher Secondary/+2) or a degree program (BBA, BBM, BIM, BBS, MBA,
 * MBS). School programs have no semesters and no university.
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

    /** Class 8-12 program (no semester / university applies). */
    public function isSchool(): bool
    {
        return in_array($this->academicLevel?->slug, ['secondary', 'higher-secondary'], true);
    }
    public function subjects() { return $this->belongsToMany(Subject::class, 'program_subject')->withTimestamps(); }
    public function courses() { return $this->belongsToMany(Course::class, 'course_program')->withTimestamps(); }
}

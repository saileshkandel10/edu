<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Academic level: Secondary, Higher Secondary (+2), Bachelor or Master. */
class AcademicLevel extends Model
{
    use HasFactory;

    protected $table = 'academic_levels';

    protected $fillable = ['name','slug','range_label','description','image','icon','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function semesters() { return $this->hasMany(Semester::class)->orderBy('sort_order'); }
    public function programs() { return $this->hasMany(Program::class)->orderBy('sort_order'); }
    public function courses() { return $this->hasMany(Course::class); }
}

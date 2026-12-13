<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $table = 'subjects';

    protected $fillable = ['name','slug','icon','description','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function semesters() { return $this->belongsToMany(Semester::class, 'semester_subject')->withTimestamps(); }
    public function programs() { return $this->belongsToMany(Program::class, 'program_subject')->withTimestamps(); }
    public function courses() { return $this->hasMany(Course::class); }
}

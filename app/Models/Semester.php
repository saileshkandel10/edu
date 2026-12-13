<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A semester within a degree level (Bachelor 1st-8th, Master 1st-4th).
 * Replaces the old school-class concept in the 2026-12-13 pivot.
 */
class Semester extends Model
{
    use HasFactory;

    protected $table = 'semesters';

    protected $fillable = ['academic_level_id','name','semester_number','slug','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function academicLevel() { return $this->belongsTo(AcademicLevel::class); }
    public function subjects() { return $this->belongsToMany(Subject::class, 'semester_subject')->withTimestamps(); }
    public function courses() { return $this->hasMany(Course::class); }

    /** Unambiguous label for admin selects, e.g. "Bachelor · 1st Semester". */
    public function getAdminLabelAttribute(): string
    {
        return trim(($this->academicLevel?->name ? $this->academicLevel->name.' · ' : '').$this->name);
    }

    /** Ordinal label for a semester number, e.g. 1 -> "1st Semester". */
    public static function ordinalName(int $number): string
    {
        $suffix = match ($number) {
            1 => 'st', 2 => 'nd', 3 => 'rd', default => 'th',
        };

        return $number.$suffix.' Semester';
    }
}

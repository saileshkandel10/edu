<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';

    protected $fillable = ['academic_level_id','semester_id','subject_id','title','slug','subtitle','description','type','price','discount_price','thumbnail','lessons_count','duration_text','featured','sort_order','status'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    use SoftDeletes;
    protected $casts = ['featured' => 'boolean', 'price' => 'decimal:2', 'discount_price' => 'decimal:2'];
    public function academicLevel() { return $this->belongsTo(AcademicLevel::class); }
    public function semester() { return $this->belongsTo(Semester::class); }
    public function programs() { return $this->belongsToMany(Program::class, 'course_program')->withTimestamps(); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function teachers() { return $this->belongsToMany(Teacher::class, 'course_teacher')->withTimestamps(); }
    public function chapters() { return $this->hasMany(Chapter::class)->orderBy('sort_order'); }
    public function lessons() { return $this->hasManyThrough(Lesson::class, Chapter::class); }
    public function liveClasses() { return $this->hasMany(LiveClass::class); }
    public function enquiries() { return $this->hasMany(Enquiry::class); }
    public function enrolments() { return $this->hasMany(Enrolment::class); }
    public function orders() { return $this->hasMany(Order::class); }

    /** Program names for chips, e.g. "BBA / BBM / BIM" (relation must be loaded). */
    public function getProgramLabelAttribute(): ?string
    {
        return $this->relationLoaded('programs') && $this->programs->isNotEmpty()
            ? $this->programs->pluck('name')->join(' / ')
            : null;
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'live' => 'Live',
            'recorded' => 'Recorded',
            default => 'Live + Recorded',
        };
    }

    /** Effective price (discount wins); null = price to be announced. */
    public function getEffectivePriceAttribute(): ?float
    {
        $price = $this->discount_price ?? $this->price;

        return $price === null ? null : (float) $price;
    }

    public function getPriceLabelAttribute(): string
    {
        return $this->effective_price === null
            ? 'Price: to be announced'
            : 'NPR '.number_format($this->effective_price);
    }
}

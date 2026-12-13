<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudyMaterial extends Model
{
    use HasFactory;

    protected $table = 'study_materials';

    protected $fillable = ['academic_level_id','program_id','semester_id','subject_id','title','slug','category','label','description','file_path','external_url','is_free','featured','downloads','sort_order','status','teacher_id','course_id'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    protected $casts = ['is_free' => 'boolean', 'featured' => 'boolean'];
    public function academicLevel() { return $this->belongsTo(AcademicLevel::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function semester() { return $this->belongsTo(Semester::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function course() { return $this->belongsTo(Course::class); }

    /** Only free materials with an uploaded file or external URL download publicly. */
    public function getIsDownloadableAttribute(): bool
    {
        return $this->is_free && (filled($this->file_path) || filled($this->external_url));
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'notes' => 'Chapter-wise Notes',
            'model-questions' => 'Model Questions',
            'previous-year' => 'Previous Year Questions',
            'syllabus' => 'Syllabus & Worksheets',
            'worksheet' => 'Worksheets',
            default => ucfirst(str_replace('-', ' ', (string) $this->category)),
        };
    }
}

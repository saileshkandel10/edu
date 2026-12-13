<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveClass extends Model
{
    use HasFactory;

    protected $table = 'live_classes';

    protected $fillable = ['course_id','teacher_id','program_id','semester_id','subject_id','title','topic','starts_at','duration_minutes','meeting_link','recording_url','featured','status','sort_order'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

    // Private: never serialized or rendered on public pages (Batch 7 only).
    protected $hidden = ['meeting_link', 'recording_url'];

    /** Scheduled classes that have not happened yet (null schedule included). */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '>=', now()));
    }

    /** Dated classes first (soonest first), then "Schedule to be announced". */
    public function scopeUpcomingOrder(Builder $query): Builder
    {
        return $query->orderByRaw('starts_at IS NULL')
            ->orderBy('starts_at')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
    protected $casts = ['featured' => 'boolean', 'starts_at' => 'datetime'];
    public function course() { return $this->belongsTo(Course::class); }
    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function semester() { return $this->belongsTo(Semester::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function getScheduleLabelAttribute(): string
    {
        return $this->starts_at
            ? $this->starts_at->copy()->timezone('Asia/Kathmandu')->format('d M Y, h:i A').' (NPT)'
            : 'Schedule to be announced';
    }
}

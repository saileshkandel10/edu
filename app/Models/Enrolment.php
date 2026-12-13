<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrolment extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled', 'completed'];

    /** Statuses that block a duplicate enrolment request for the same course. */
    public const ACTIVE_STATUSES = ['pending', 'approved', 'completed'];

    protected $fillable = [
        'user_id', 'course_id', 'status', 'requested_at',
        'reviewed_at', 'reviewed_by', 'note',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function course() { return $this->belongsTo(Course::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst($this->status);
    }

    /** Tailwind classes for the status badge (design-system colours). */
    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            'approved', 'completed' => 'bg-success/10 text-success',
            'pending' => 'bg-accent/15 text-navy',
            'rejected' => 'bg-red-50 text-red-700',
            default => 'bg-canvas text-muted',
        };
    }
}

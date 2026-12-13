<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class LiveClass extends Model
{
    use HasFactory;

    protected $table = 'live_classes';

    /** Join opens this many minutes before starts_at. */
    public const JOIN_EARLY_MINUTES = 15;

    public const PLATFORMS = [
        'zoom' => 'Zoom',
        'google_meet' => 'Google Meet',
        'other' => 'Other / custom link',
    ];

    protected $fillable = ['course_id', 'teacher_id', 'program_id', 'semester_id', 'subject_id',
        'title', 'topic', 'starts_at', 'duration_minutes', 'platform', 'meeting_link',
        'recording_url', 'recording_available', 'featured', 'status', 'cancel_reason', 'sort_order'];

    // Private: never serialized or rendered on public pages. Students join
    // via the checked redirect endpoint; the link is never in page source.
    protected $hidden = ['meeting_link', 'recording_url'];

    protected $casts = [
        'featured' => 'boolean',
        'recording_available' => 'boolean',
        'starts_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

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

    /**
     * Classes a student may see/join (Batch 7 access rule):
     * - linked to a course: approved/completed enrolment in that course;
     * - no course but a program: student's program matches, and the
     *   semester (when set) matches the student's semester number;
     * - neither course nor program: nobody (admin only) — fail closed.
     */
    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        $approvedCourseIds = Enrolment::where('user_id', $user->id)
            ->whereIn('status', ['approved', 'completed'])->pluck('course_id');

        return $query->where(function (Builder $q) use ($user, $approvedCourseIds) {
            $q->whereIn('course_id', $approvedCourseIds)
                ->orWhere(function (Builder $p) use ($user) {
                    $p->whereNull('course_id')
                        ->whereNotNull('program_id')
                        ->where('program_id', $user->program_id)
                        ->where(fn (Builder $s) => $s->whereNull('semester_id')
                            ->orWhereHas('semester', fn (Builder $sem) => $sem
                                ->where('semester_number', (int) $user->semester_number)));
                });
        });
    }

    public function course() { return $this->belongsTo(Course::class); }
    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function semester() { return $this->belongsTo(Semester::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function attendance() { return $this->hasMany(ClassAttendance::class)->orderBy('joined_at'); }
    public function reminders() { return $this->hasMany(LiveClassReminder::class); }

    /** Same access rule as scopeAccessibleTo, for a single class. */
    public function accessibleBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }
        if ($this->course_id) {
            return Enrolment::where('user_id', $user->id)
                ->where('course_id', $this->course_id)
                ->whereIn('status', ['approved', 'completed'])->exists();
        }
        if (! $this->program_id || (int) $this->program_id !== (int) $user->program_id) {
            return false;
        }

        return ! $this->semester_id
            || (int) $this->semester?->semester_number === (int) $user->semester_number;
    }

    /** Students eligible for reminders/attendance (inverse of accessibleBy). */
    public function eligibleStudents()
    {
        if ($this->course_id) {
            return User::where('role', 'student')
                ->whereHas('enrolments', fn (Builder $q) => $q
                    ->where('course_id', $this->course_id)
                    ->whereIn('status', ['approved', 'completed']))
                ->get();
        }
        if (! $this->program_id) {
            return collect();
        }

        return User::where('role', 'student')
            ->where('program_id', $this->program_id)
            ->when($this->semester_id, fn (Builder $q) => $q
                ->where('semester_number', (int) $this->semester?->semester_number))
            ->get();
    }

    public function getEffectiveDurationAttribute(): int
    {
        return $this->duration_minutes ?: 60;
    }

    public function getEndsAtAttribute(): ?Carbon
    {
        return $this->starts_at?->copy()->addMinutes($this->effective_duration);
    }

    public function getJoinOpensAtAttribute(): ?Carbon
    {
        return $this->starts_at?->copy()->subMinutes(self::JOIN_EARLY_MINUTES);
    }

    public function isLiveNow(?Carbon $at = null): bool
    {
        $at ??= now();

        return $this->status === 'scheduled' && $this->starts_at
            && $at->betweenIncluded($this->starts_at, $this->ends_at);
    }

    /** Join window: 15 minutes before start until the class ends. */
    public function joinWindowOpen(?Carbon $at = null): bool
    {
        $at ??= now();

        return $this->status === 'scheduled' && $this->starts_at
            && $at->betweenIncluded($this->join_opens_at, $this->ends_at);
    }

    /** tba | upcoming | joinable | live | ended | cancelled | draft | completed */
    public function getStateAttribute(): string
    {
        if ($this->status !== 'scheduled') {
            return $this->status;
        }
        if (! $this->starts_at) {
            return 'tba';
        }
        if ($this->isLiveNow()) {
            return 'live';
        }
        if ($this->joinWindowOpen()) {
            return 'joinable';
        }

        return now()->lt($this->starts_at) ? 'upcoming' : 'ended';
    }

    public function getStateLabelAttribute(): string
    {
        return match ($this->state) {
            'live' => '🔴 Live now',
            'joinable' => 'Join open',
            'upcoming' => 'Upcoming',
            'tba' => 'Schedule to be announced',
            'ended' => 'Ended',
            'cancelled' => 'Cancelled',
            'completed' => 'Completed',
            default => ucfirst($this->state),
        };
    }

    /** Explicit platform, else auto-detected from the meeting link host. */
    public function getPlatformLabelAttribute(): ?string
    {
        $platform = $this->platform ?: self::detectPlatform($this->meeting_link);

        return $platform ? (self::PLATFORMS[$platform] ?? 'Online class') : null;
    }

    public static function detectPlatform(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === 'zoom.us' || str_ends_with($host, '.zoom.us') || str_contains($host, 'zoom.')) {
            return 'zoom';
        }
        if ($host === 'meet.google.com') {
            return 'google_meet';
        }

        return 'other';
    }

    public function getRecordingVisibleAttribute(): bool
    {
        // Listing queries select a has_recording flag instead of the URL
        // itself, so the private link never reaches a listing page.
        return (bool) ($this->recording_available
            && ($this->recording_url || $this->attributes['has_recording'] ?? false));
    }

    public function getScheduleLabelAttribute(): string
    {
        return $this->starts_at
            ? $this->starts_at->copy()->timezone('Asia/Kathmandu')->format('d M Y, h:i A').' (NPT)'
            : 'Schedule to be announced';
    }

    /** e.g. "Today, 7:00 PM NPT · 60 min · Zoom" */
    public function getWhenLabelAttribute(): string
    {
        if (! $this->starts_at) {
            return 'Schedule to be announced';
        }
        $start = $this->starts_at->copy()->timezone('Asia/Kathmandu');
        $day = match (true) {
            $start->isToday() => 'Today',
            $start->isTomorrow() => 'Tomorrow',
            default => $start->format('D, d M Y'),
        };

        return $day.', '.$start->format('h:i A').' NPT · '.$this->effective_duration.' min'
            .($this->platform_label ? ' · '.$this->platform_label : '');
    }
}

<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    /** Universities Aarem students come from (Batch 4 registration). */
    public const UNIVERSITIES = [
        'Tribhuvan University',
        'Purbanchal University',
        'Pokhara University',
        'Other',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'program_id',
        'semester_number',
        'university',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function classAttendance()
    {
        return $this->hasMany(ClassAttendance::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function enrolments()
    {
        return $this->hasMany(Enrolment::class)->latest('requested_at');
    }

    /** Latest enrolment for a course, if any (for enrol buttons/badges). */
    public function enrolmentFor(int $courseId): ?Enrolment
    {
        if ($this->relationLoaded('enrolments')) {
            return $this->enrolments->firstWhere('course_id', $courseId);
        }

        return $this->enrolments()->where('course_id', $courseId)->first();
    }

    /** e.g. "BBA · 8th Semester · Tribhuvan University" */
    public function getStudyLabelAttribute(): ?string
    {
        $parts = array_filter([
            $this->program?->name,
            $this->semester_number ? Semester::ordinalName((int) $this->semester_number) : null,
            $this->university,
        ]);

        return $parts ? implode(' · ', $parts) : null;
    }

    /** WhatsApp chat link for this student's own number, if given. */
    public function getWhatsappUrlAttribute(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '977'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }

    public function teacherProfile()
    {
        return $this->hasOne(Teacher::class);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}

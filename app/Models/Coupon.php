<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'type', 'value', 'max_uses', 'used_count',
        'starts_at', 'expires_at', 'active', 'course_id',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'active' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function course() { return $this->belongsTo(Course::class); }
    public function orders() { return $this->hasMany(Order::class); }

    public static function findByCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::where('code', $code)->first();
    }

    /** Human-readable reason the coupon cannot be used, or null if valid. */
    public function validationError(Course $course): ?string
    {
        if (! $this->active) {
            return 'This coupon is not active.';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'This coupon is not valid yet.';
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'This coupon has expired.';
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'This coupon has reached its usage limit.';
        }
        if ($this->course_id !== null && (int) $this->course_id !== (int) $course->id) {
            return 'This coupon does not apply to this course.';
        }

        return null;
    }

    /** Discount in NPR for a given amount (never exceeds the amount). */
    public function discountFor(float $amount): float
    {
        $discount = $this->type === 'percent'
            ? $amount * min((float) $this->value, 100) / 100
            : (float) $this->value;

        return round(min($discount, $amount), 2);
    }

    public function getLabelAttribute(): string
    {
        return $this->type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'% off'
            : 'NPR '.number_format((float) $this->value).' off';
    }
}

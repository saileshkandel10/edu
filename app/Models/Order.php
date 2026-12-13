<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'pending_verification', 'paid', 'failed', 'cancelled', 'refunded'];
    public const METHODS = ['esewa', 'khalti', 'manual', 'free'];

    protected $fillable = [
        'order_number', 'user_id', 'enrolment_id', 'course_id', 'coupon_id',
        'coupon_code', 'amount', 'discount', 'total', 'currency', 'status',
        'payment_method', 'gateway_ref', 'receipt_path', 'note', 'meta', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'meta' => 'array',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                do {
                    $number = 'AAR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
                } while (static::where('order_number', $number)->exists());
                $order->order_number = $number;
            }
        });
    }

    public function user() { return $this->belongsTo(User::class); }
    public function course() { return $this->belongsTo(Course::class); }
    public function enrolment() { return $this->belongsTo(Enrolment::class); }
    public function coupon() { return $this->belongsTo(Coupon::class); }

    public function isPaid(): bool { return $this->status === 'paid'; }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending_verification' => 'Pending verification',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'bg-success/10 text-success',
            'pending', 'pending_verification' => 'bg-accent/15 text-navy',
            'failed' => 'bg-red-50 text-red-700',
            default => 'bg-canvas text-muted',
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'esewa' => 'eSewa',
            'khalti' => 'Khalti',
            'manual' => 'Manual / bank transfer',
            'free' => 'Free',
            default => '—',
        };
    }

    public function getTotalLabelAttribute(): string
    {
        return $this->currency.' '.number_format((float) $this->total, 2);
    }

    /** Total in paisa (Khalti amount unit). */
    public function getTotalPaisaAttribute(): int
    {
        return (int) round((float) $this->total * 100);
    }

    /** Amount string exactly as signed/sent to eSewa (no thousands separators). */
    public function esewaAmountString(): string
    {
        return number_format((float) $this->total, 2, '.', '');
    }
}

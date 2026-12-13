<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** One row per student who clicked Join for a live class (Batch 7). */
class ClassAttendance extends Model
{
    use HasFactory;

    protected $table = 'class_attendance';

    protected $fillable = ['live_class_id', 'user_id', 'joined_at'];

    protected $casts = ['joined_at' => 'datetime'];

    public function liveClass() { return $this->belongsTo(LiveClass::class); }
    public function user() { return $this->belongsTo(User::class); }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Marks a reminder email as sent so hourly runs never duplicate (Batch 7). */
class LiveClassReminder extends Model
{
    use HasFactory;

    protected $fillable = ['live_class_id', 'user_id', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public function liveClass() { return $this->belongsTo(LiveClass::class); }
    public function user() { return $this->belongsTo(User::class); }
}

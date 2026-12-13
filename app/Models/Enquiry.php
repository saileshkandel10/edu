<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    use HasFactory;

    protected $table = 'enquiries';

    protected $fillable = ['course_id','live_class_id','name','email','phone','program_label','semester_label','subject','type','message','source','status','read_at','replied_at'];

    public function scopeNew(Builder $query): Builder { return $query->where('status', 'new'); }

    protected $casts = ['read_at' => 'datetime', 'replied_at' => 'datetime'];
    public function course() { return $this->belongsTo(Course::class); }
    public function liveClass() { return $this->belongsTo(LiveClass::class); }
}

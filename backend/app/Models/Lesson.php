<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    protected $guarded = [];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    // Each lesson has at most one coding task (enforced by a unique index)
    public function assignment()
    {
        return $this->hasOne(Assignment::class);
    }
}

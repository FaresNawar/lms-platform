<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $guarded = [];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // The instructor's correction wins over the AI's score
    public function finalScore(): ?int
    {
        return $this->override_score ?? $this->score;
    }
}

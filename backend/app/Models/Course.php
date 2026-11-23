<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'instructor_id' => 'integer',
    ];

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }

    // The coding tasks of all the course's lessons
    public function assignments()
    {
        return $this->hasManyThrough(Assignment::class, Lesson::class);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments')->withTimestamps();
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->instructor_id === $user->id;
    }

    public function hasStudent(User $user): bool
    {
        return $this->students()->whereKey($user->id)->exists();
    }

    // The instructor and enrolled students may open the lessons
    public function canBeOpenedBy(User $user): bool
    {
        return $this->isTaughtBy($user) || $this->hasStudent($user);
    }
}

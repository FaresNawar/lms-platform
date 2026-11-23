<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\SubmissionController;
use App\Http\Middleware\FirebaseAuth;
use Illuminate\Support\Facades\Route;

// Valid Firebase login is enough
Route::middleware(FirebaseAuth::class)->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/register', [AuthController::class, 'register']);
});

// Valid login AND a profile in our database.
// Who may do what (student / course instructor) is checked inside each controller method.
Route::middleware(FirebaseAuth::class.':profile')->group(function () {
    // Courses
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/my-courses', [CourseController::class, 'mine']);
    Route::get('/teaching', [CourseController::class, 'teaching']);
    Route::post('/courses', [CourseController::class, 'store']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::put('/courses/{course}', [CourseController::class, 'update']);
    Route::delete('/courses/{course}', [CourseController::class, 'destroy']);
    Route::post('/courses/{course}/enroll', [CourseController::class, 'enroll']);
    Route::delete('/courses/{course}/enroll', [CourseController::class, 'unenroll']);

    // Lessons (each with an optional coding task)
    Route::post('/courses/{course}/lessons', [LessonController::class, 'store']);
    Route::get('/lessons/{lesson}', [LessonController::class, 'show']);
    Route::put('/lessons/{lesson}', [LessonController::class, 'update']);
    Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy']);

    // Submissions and grading
    Route::get('/assignments/{assignment}/submissions', [SubmissionController::class, 'index']);
    Route::post('/assignments/{assignment}/submissions', [SubmissionController::class, 'store'])
        ->middleware('throttle:10,1'); // max 10 submissions a minute: each one costs an AI call
    Route::patch('/submissions/{submission}', [SubmissionController::class, 'review']);
});

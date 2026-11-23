<?php

namespace Tests;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    private const PROJECT_ID = 'test-project';

    private const KEY_ID = 'test-key';

    protected function setUp(): void
    {
        parent::setUp();

        // Pretend to be Firebase: a test-only key pair (tests/Fixtures) replaces Google's
        // real public keys, so the real FirebaseAuth middleware runs unchanged in every test.
        config(['services.firebase.project_id' => self::PROJECT_ID]);
        Cache::forever('firebase_public_certs', [self::KEY_ID => file_get_contents(__DIR__.'/Fixtures/test-public-key.pem')]);
    }

    // Sends the next requests with a valid Firebase token for this Firebase account
    protected function asFirebaseUser(string $uid, ?string $email = null): static
    {
        $now = time();
        $token = JWT::encode([
            'iss' => 'https://securetoken.google.com/'.self::PROJECT_ID,
            'aud' => self::PROJECT_ID,
            'sub' => $uid,
            'email' => $email,
            'iat' => $now,
            'exp' => $now + 3600,
        ], file_get_contents(__DIR__.'/Fixtures/test-private-key.pem'), 'RS256', self::KEY_ID);

        return $this->withToken($token);
    }

    // Sends the next requests as this user of our database
    protected function actingAsUser(User $user): static
    {
        return $this->asFirebaseUser($user->firebase_uid, $user->email);
    }

    // A course with one lesson that has a coding task; returns the task
    protected function createCourseWithTask(User $instructor, bool $published = true): Assignment
    {
        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Python Basics',
            'language' => 'python',
            'is_published' => $published,
        ]);

        $lesson = $course->lessons()->create(['title' => 'Variables', 'position' => 1, 'content' => '# Variables']);

        return $lesson->assignment()->create([
            'title' => 'Greet',
            'instructions' => 'Print a greeting.',
            'requirements' => 'Must call print().',
            'max_score' => 100,
        ]);
    }

    protected function enroll(User $student, Assignment $assignment): void
    {
        $assignment->lesson->course->students()->attach($student->id);
    }
}

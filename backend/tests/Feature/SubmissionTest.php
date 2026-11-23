<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\User;
use App\Services\AiGrader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private User $student;

    private Assignment $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer(); // run the grading right away instead of after the response

        $this->instructor = User::factory()->instructor()->create();
        $this->student = User::factory()->create();
        $this->task = $this->createCourseWithTask($this->instructor);
        $this->enroll($this->student, $this->task);
    }

    private function claudeAnswers(array $answer): void
    {
        $this->partialMock(AiGrader::class, fn ($mock) => $mock->shouldReceive('askClaude')->andReturn($answer));
    }

    private function submit(User $as, string $code = 'print("hi")')
    {
        return $this->actingAsUser($as)->postJson("/api/assignments/{$this->task->id}/submissions", ['code' => $code]);
    }

    public function test_an_enrolled_student_submission_is_graded_by_the_ai(): void
    {
        $this->claudeAnswers(['score' => 90, 'feedback' => 'Nice work.']);

        $this->submit($this->student)->assertCreated();

        $this->assertDatabaseHas('submissions', [
            'user_id' => $this->student->id,
            'status' => 'graded',
            'score' => 90,
            'feedback' => 'Nice work.',
        ]);
    }

    public function test_the_ai_score_is_kept_between_zero_and_the_max_score(): void
    {
        $this->claudeAnswers(['score' => 500, 'feedback' => 'Wow.']);

        $this->submit($this->student);

        $this->assertDatabaseHas('submissions', ['score' => 100]);
    }

    public function test_the_submission_is_marked_failed_when_the_ai_is_unavailable(): void
    {
        config(['services.anthropic.key' => null]); // the real grader stops before calling the API

        $this->submit($this->student)->assertCreated();

        $this->assertDatabaseHas('submissions', ['status' => 'failed', 'score' => null]);
    }

    public function test_students_must_be_enrolled_to_submit(): void
    {
        $this->submit(User::factory()->create())->assertForbidden();
    }

    public function test_code_is_required(): void
    {
        $this->submit($this->student, '')->assertUnprocessable();
    }

    public function test_students_only_see_their_own_submissions(): void
    {
        $this->claudeAnswers(['score' => 50, 'feedback' => 'Ok.']);
        $classmate = User::factory()->create();
        $this->enroll($classmate, $this->task);
        $this->submit($this->student);
        $this->submit($classmate);

        $this->actingAsUser($this->student)
            ->getJson("/api/assignments/{$this->task->id}/submissions")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.student', $this->student->name);
    }

    public function test_the_instructor_sees_every_submission(): void
    {
        $this->claudeAnswers(['score' => 50, 'feedback' => 'Ok.']);
        $this->submit($this->student);
        $this->submit($this->student);

        $this->actingAsUser($this->instructor)
            ->getJson("/api/assignments/{$this->task->id}/submissions")
            ->assertOk()
            ->assertJsonCount(2);
    }

    public function test_the_instructor_can_override_the_ai_score(): void
    {
        $this->claudeAnswers(['score' => 40, 'feedback' => 'Missing print.']);
        $id = $this->submit($this->student)->json('id');

        $this->actingAsUser($this->instructor)
            ->patchJson("/api/submissions/{$id}", ['override_score' => 80, 'override_comment' => 'print() is there.'])
            ->assertOk()
            ->assertJson(['score' => 80, 'ai_score' => 40, 'override_comment' => 'print() is there.']);
    }

    public function test_override_score_cannot_exceed_the_max_score(): void
    {
        $this->claudeAnswers(['score' => 40, 'feedback' => 'Ok.']);
        $id = $this->submit($this->student)->json('id');

        $this->actingAsUser($this->instructor)
            ->patchJson("/api/submissions/{$id}", ['override_score' => 101])
            ->assertUnprocessable();
    }

    public function test_only_the_course_instructor_can_review(): void
    {
        $this->claudeAnswers(['score' => 40, 'feedback' => 'Ok.']);
        $id = $this->submit($this->student)->json('id');

        foreach ([$this->student, User::factory()->instructor()->create()] as $user) {
            $this->actingAsUser($user)
                ->patchJson("/api/submissions/{$id}", ['override_score' => 100])
                ->assertForbidden();
        }
    }
}

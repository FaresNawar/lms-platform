<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->instructor = User::factory()->instructor()->create();
        $this->student = User::factory()->create();
    }

    // ---- Students ----

    public function test_the_catalog_lists_only_published_courses(): void
    {
        $this->createCourseWithTask($this->instructor);
        $this->createCourseWithTask($this->instructor, published: false);

        $this->actingAsUser($this->student)->getJson('/api/courses')->assertOk()->assertJsonCount(1);
    }

    public function test_a_student_can_enroll_and_open_lessons(): void
    {
        $task = $this->createCourseWithTask($this->instructor);
        $course = $task->lesson->course;

        $this->actingAsUser($this->student)->getJson("/api/lessons/{$task->lesson_id}")->assertForbidden();
        $this->actingAsUser($this->student)->postJson("/api/courses/{$course->id}/enroll")->assertOk();
        $this->actingAsUser($this->student)->getJson("/api/lessons/{$task->lesson_id}")
            ->assertOk()
            ->assertJsonPath('assignment.id', $task->id);
    }

    public function test_instructors_cannot_enroll(): void
    {
        $course = $this->createCourseWithTask($this->instructor)->lesson->course;

        $this->actingAsUser(User::factory()->instructor()->create())
            ->postJson("/api/courses/{$course->id}/enroll")
            ->assertForbidden();
    }

    public function test_unpublished_courses_are_hidden_from_students(): void
    {
        $course = $this->createCourseWithTask($this->instructor, published: false)->lesson->course;

        $this->actingAsUser($this->student)->getJson("/api/courses/{$course->id}")->assertNotFound();
        $this->actingAsUser($this->student)->postJson("/api/courses/{$course->id}/enroll")->assertNotFound();
    }

    public function test_my_courses_shows_progress(): void
    {
        $task = $this->createCourseWithTask($this->instructor);
        $this->enroll($this->student, $task);
        $task->submissions()->create(['user_id' => $this->student->id, 'code' => 'x', 'status' => 'graded', 'score' => 70]);

        $this->actingAsUser($this->student)->getJson('/api/my-courses')
            ->assertOk()
            ->assertJsonPath('0.tasks_count', 1)
            ->assertJsonPath('0.tasks_done', 1);

        $this->actingAsUser($this->student)->getJson("/api/courses/{$task->lesson->course_id}")
            ->assertJsonPath('lessons.0.best_score', 70);
    }

    // ---- Instructors ----

    public function test_an_instructor_can_create_a_course(): void
    {
        $this->actingAsUser($this->instructor)
            ->postJson('/api/courses', ['title' => 'Web 101', 'language' => 'web'])
            ->assertCreated();

        $this->actingAsUser($this->instructor)->getJson('/api/teaching')
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Web 101')
            ->assertJsonPath('0.is_published', false);
    }

    public function test_students_cannot_create_courses(): void
    {
        $this->actingAsUser($this->student)
            ->postJson('/api/courses', ['title' => 'Web 101', 'language' => 'web'])
            ->assertForbidden();
    }

    public function test_only_the_owner_can_edit_or_delete_a_course(): void
    {
        $course = $this->createCourseWithTask($this->instructor)->lesson->course;
        $other = User::factory()->instructor()->create();
        $changes = ['title' => 'New title', 'language' => 'python', 'is_published' => true];

        $this->actingAsUser($other)->putJson("/api/courses/{$course->id}", $changes)->assertForbidden();
        $this->actingAsUser($other)->deleteJson("/api/courses/{$course->id}")->assertForbidden();

        $this->actingAsUser($this->instructor)->putJson("/api/courses/{$course->id}", $changes)->assertOk();
        $this->assertSame('New title', $course->fresh()->title);

        $this->actingAsUser($this->instructor)->deleteJson("/api/courses/{$course->id}")->assertNoContent();
        $this->assertModelMissing($course);
    }

    public function test_an_instructor_can_add_a_lesson_with_a_task(): void
    {
        $course = $this->createCourseWithTask($this->instructor)->lesson->course;

        $id = $this->actingAsUser($this->instructor)->postJson("/api/courses/{$course->id}/lessons", [
            'title' => 'Loops',
            'content' => '# Loops',
            'assignment' => ['title' => 'Count', 'instructions' => 'Count to 3.', 'max_score' => 10],
        ])->assertCreated()->json('id');

        $this->actingAsUser($this->instructor)->getJson("/api/lessons/{$id}")
            ->assertJsonPath('position', 2)
            ->assertJsonPath('assignment.max_score', 10);
    }

    public function test_sending_a_null_task_removes_it(): void
    {
        $task = $this->createCourseWithTask($this->instructor);

        $this->actingAsUser($this->instructor)
            ->putJson("/api/lessons/{$task->lesson_id}", ['title' => 'Reading only', 'assignment' => null])
            ->assertOk();

        $this->assertModelMissing($task);
    }

    public function test_only_the_owner_can_add_or_edit_lessons(): void
    {
        $task = $this->createCourseWithTask($this->instructor);
        $other = User::factory()->instructor()->create();

        $this->actingAsUser($other)->postJson("/api/courses/{$task->lesson->course_id}/lessons", ['title' => 'X'])->assertForbidden();
        $this->actingAsUser($other)->putJson("/api/lessons/{$task->lesson_id}", ['title' => 'X'])->assertForbidden();
        $this->actingAsUser($other)->deleteJson("/api/lessons/{$task->lesson_id}")->assertForbidden();
    }
}

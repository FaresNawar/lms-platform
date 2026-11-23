<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    // GET /api/lessons/{lesson}
    public function show(Request $request, Lesson $lesson): JsonResponse
    {
        $user = $request->user();
        $course = $lesson->course;
        abort_unless($course->canBeOpenedBy($user), 403, 'Enroll in this course to open its lessons.');

        $siblings = $course->lessons()->get(['id']); // already ordered by position
        $index = $siblings->search(fn ($l) => $l->id === $lesson->id);
        $assignment = $lesson->assignment;

        return response()->json([
            'id' => $lesson->id,
            'title' => $lesson->title,
            'content' => $lesson->content,
            'position' => $index + 1,
            'total' => $siblings->count(),
            'prev_id' => $siblings->get($index - 1)?->id,
            'next_id' => $siblings->get($index + 1)?->id,
            'is_owner' => $course->isTaughtBy($user),
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'language' => $course->language,
            ],
            'assignment' => $assignment ? [
                'id' => $assignment->id,
                'title' => $assignment->title,
                'instructions' => $assignment->instructions,
                'requirements' => $assignment->requirements,
                'starter_code' => $assignment->starter_code,
                'max_score' => $assignment->max_score,
            ] : null,
        ]);
    }

    // POST /api/courses/{course}/lessons: the new lesson goes at the end
    public function store(Request $request, Course $course): JsonResponse
    {
        abort_unless($course->isTaughtBy($request->user()), 403, 'Only the course instructor can add lessons.');
        $data = $this->validated($request);

        $lesson = $course->lessons()->create([
            'title' => $data['title'],
            'content' => $data['content'] ?? null,
            'position' => ($course->lessons()->max('position') ?? 0) + 1,
        ]);
        $this->saveAssignment($lesson, $data);

        return response()->json(['id' => $lesson->id], 201);
    }

    // PUT /api/lessons/{lesson}
    public function update(Request $request, Lesson $lesson): JsonResponse
    {
        abort_unless($lesson->course->isTaughtBy($request->user()), 403, 'Only the course instructor can edit lessons.');
        $data = $this->validated($request);

        $lesson->update(['title' => $data['title'], 'content' => $data['content'] ?? null]);
        $this->saveAssignment($lesson, $data);

        return response()->json(['id' => $lesson->id]);
    }

    // DELETE /api/lessons/{lesson}: also deletes its task and submissions
    public function destroy(Request $request, Lesson $lesson): JsonResponse
    {
        abort_unless($lesson->course->isTaughtBy($request->user()), 403, 'Only the course instructor can delete lessons.');

        $lesson->delete();

        return response()->json(null, 204);
    }

    // A lesson and its optional coding task are edited together in one form
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'nullable|string|max:50000',
            'assignment' => 'nullable|array',
            'assignment.title' => 'required_with:assignment|string|max:150',
            'assignment.instructions' => 'required_with:assignment|string|max:5000',
            'assignment.requirements' => 'nullable|string|max:5000',
            'assignment.starter_code' => 'nullable|string|max:20000',
            'assignment.max_score' => 'required_with:assignment|integer|min:1|max:1000',
        ]);
    }

    // Creates, updates, or (when "assignment" is null) removes the lesson's task
    private function saveAssignment(Lesson $lesson, array $data): void
    {
        if (! array_key_exists('assignment', $data)) {
            return;
        }

        if ($data['assignment'] === null) {
            $lesson->assignment()->delete();

            return;
        }

        $lesson->assignment()->updateOrCreate([], $data['assignment']);
    }
}

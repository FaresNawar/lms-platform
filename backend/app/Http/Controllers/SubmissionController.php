<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Submission;
use App\Services\AiGrader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubmissionController extends Controller
{
    // GET /api/assignments/{assignment}/submissions
    // Students see their own submissions; the course's instructor sees everyone's.
    public function index(Request $request, Assignment $assignment): JsonResponse
    {
        $user = $request->user();
        $course = $assignment->lesson->course;

        $query = $assignment->submissions()->with('user:id,name')->latest('id');

        if (! $course->isTaughtBy($user)) {
            abort_unless($course->hasStudent($user), 403, 'Enroll in this course to see its submissions.');
            $query->where('user_id', $user->id);
        }

        return response()->json($query->get()->map(fn (Submission $s) => $this->present($s)));
    }

    // POST /api/assignments/{assignment}/submissions
    public function store(Request $request, Assignment $assignment, AiGrader $grader): JsonResponse
    {
        $user = $request->user();
        abort_unless($assignment->lesson->course->hasStudent($user), 403, 'Enroll in this course to submit.');

        $data = $request->validate([
            'code' => 'required|string|max:20000',
        ]);

        $submission = $assignment->submissions()->create([
            'user_id' => $user->id,
            'code' => $data['code'],
            'status' => 'pending',
        ]);

        // Grading takes a few seconds, so it runs after the response is sent.
        // The page polls the list above until the status is no longer "pending".
        defer(fn () => $grader->grade($submission));

        return response()->json($this->present($submission->load('user:id,name')), 201);
    }

    // PATCH /api/submissions/{submission}: the instructor corrects the grade
    public function review(Request $request, Submission $submission): JsonResponse
    {
        $assignment = $submission->assignment;
        abort_unless($assignment->lesson->course->isTaughtBy($request->user()), 403, 'Only the course instructor can review.');

        $data = $request->validate([
            'override_score' => "nullable|integer|min:0|max:{$assignment->max_score}",
            'override_comment' => 'nullable|string|max:2000',
        ]);

        $submission->update($data);

        return response()->json($this->present($submission->load('user:id,name')));
    }

    private function present(Submission $s): array
    {
        return [
            'id' => $s->id,
            'student' => $s->user?->name,
            'status' => $s->status, // pending | graded | failed
            'code' => $s->code,
            'score' => $s->finalScore(),
            'ai_score' => $s->score,
            'feedback' => $s->feedback,
            'override_score' => $s->override_score,
            'override_comment' => $s->override_comment,
            'created_at' => $s->created_at,
        ];
    }
}

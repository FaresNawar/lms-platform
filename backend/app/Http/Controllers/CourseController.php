<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CourseController extends Controller
{
    // GET /api/courses: the catalog (published courses)
    public function index(Request $request): JsonResponse
    {
        $enrolledIds = $request->user()->enrolledCourses()->pluck('courses.id');

        $courses = Course::where('is_published', true)
            ->with('instructor:id,name')
            ->withCount('lessons')
            ->latest()
            ->get()
            ->map(fn (Course $c) => $this->summary($c) + ['enrolled' => $enrolledIds->contains($c->id)]);

        return response()->json($courses);
    }

    // GET /api/my-courses: the courses I'm enrolled in, with my progress
    public function mine(Request $request): JsonResponse
    {
        $user = $request->user();
        $done = $this->completedTasksPerCourse($user);

        $courses = $user->enrolledCourses()
            ->with('instructor:id,name')
            ->withCount(['lessons', 'assignments'])
            ->get()
            ->map(fn (Course $c) => $this->summary($c) + [
                'enrolled' => true,
                'tasks_count' => $c->assignments_count,
                'tasks_done' => $done[$c->id] ?? 0,
            ]);

        return response()->json($courses);
    }

    // GET /api/teaching: the courses I teach, published or not
    public function teaching(Request $request): JsonResponse
    {
        $courses = $request->user()->taughtCourses()
            ->withCount(['lessons', 'students'])
            ->latest()
            ->get()
            ->map(fn (Course $c) => $this->summary($c) + [
                'is_published' => $c->is_published,
                'students_count' => $c->students_count,
            ]);

        return response()->json($courses);
    }

    // GET /api/courses/{course}: one course with its syllabus
    public function show(Request $request, Course $course): JsonResponse
    {
        $user = $request->user();
        $isOwner = $course->isTaughtBy($user);
        abort_unless($course->is_published || $isOwner, 404);

        $course->load(['instructor:id,name', 'lessons.assignment:id,lesson_id,max_score']);
        $enrolled = $course->hasStudent($user);
        $best = $enrolled ? $this->bestScores($user, $course) : collect();

        return response()->json([
            'id' => $course->id,
            'title' => $course->title,
            'description' => $course->description,
            'language' => $course->language,
            'is_published' => $course->is_published,
            'instructor' => $course->instructor?->name,
            'enrolled' => $enrolled,
            'is_owner' => $isOwner,
            'can_open' => $enrolled || $isOwner,
            'lessons' => $course->lessons->map(fn ($l) => [
                'id' => $l->id,
                'title' => $l->title,
                'position' => $l->position,
                'assignment_id' => $l->assignment?->id,
                'max_score' => $l->assignment?->max_score,
                'best_score' => $l->assignment ? $best->get($l->assignment->id) : null,
            ]),
        ]);
    }

    // POST /api/courses
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->isInstructor(), 403, 'Only instructors can create courses.');

        $course = $request->user()->taughtCourses()->create($this->validated($request));

        return response()->json($course, 201);
    }

    // PUT /api/courses/{course}
    public function update(Request $request, Course $course): JsonResponse
    {
        abort_unless($course->isTaughtBy($request->user()), 403, 'Only the course instructor can edit it.');

        $course->update($this->validated($request));

        return response()->json($course);
    }

    // DELETE /api/courses/{course}: also deletes its lessons, tasks and submissions
    public function destroy(Request $request, Course $course): JsonResponse
    {
        abort_unless($course->isTaughtBy($request->user()), 403, 'Only the course instructor can delete it.');

        $course->delete();

        return response()->json(null, 204);
    }

    // POST /api/courses/{course}/enroll
    public function enroll(Request $request, Course $course): JsonResponse
    {
        abort_unless($request->user()->isStudent(), 403, 'Only students can enroll.');
        abort_unless($course->is_published, 404);

        // Safe to call twice: it won't create a duplicate row
        $request->user()->enrolledCourses()->syncWithoutDetaching([$course->id]);

        return response()->json(['enrolled' => true]);
    }

    // DELETE /api/courses/{course}/enroll: submissions are kept
    public function unenroll(Request $request, Course $course): JsonResponse
    {
        $request->user()->enrolledCourses()->detach($course->id);

        return response()->json(['enrolled' => false]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'language' => 'required|in:web,javascript,python',
            'is_published' => 'boolean',
        ]);
    }

    private function summary(Course $c): array
    {
        return [
            'id' => $c->id,
            'title' => $c->title,
            'description' => $c->description,
            'language' => $c->language,
            'instructor' => $c->instructor?->name,
            'lessons_count' => $c->lessons_count,
        ];
    }

    // A task counts as done once one of my submissions has a score (from the AI or the instructor).
    // Returns [course_id => number of done tasks] in a single query.
    private function completedTasksPerCourse(User $user): Collection
    {
        return Submission::query()
            ->join('assignments', 'assignments.id', '=', 'submissions.assignment_id')
            ->join('lessons', 'lessons.id', '=', 'assignments.lesson_id')
            ->where('submissions.user_id', $user->id)
            ->where(fn ($q) => $q->whereNotNull('submissions.score')->orWhereNotNull('submissions.override_score'))
            ->groupBy('lessons.course_id')
            ->selectRaw('lessons.course_id, count(distinct submissions.assignment_id) as done')
            ->pluck('done', 'course_id');
    }

    // [assignment_id => my best score] for the tasks of one course
    private function bestScores(User $user, Course $course): Collection
    {
        $assignmentIds = $course->lessons->pluck('assignment.id')->filter();

        return $user->submissions()
            ->whereIn('assignment_id', $assignmentIds)
            ->get(['assignment_id', 'score', 'override_score'])
            ->groupBy('assignment_id')
            ->map(fn ($subs) => $subs->map->finalScore()->filter(fn ($s) => $s !== null)->max());
    }
}

<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;

// Demo courses for presenting the project.
// Best order: sign up in the app, run `php artisan app:make-instructor you@example.com`,
// then `php artisan db:seed`, so the demo courses belong to an instructor who can log in.
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Course::exists()) {
            return; // don't duplicate if run twice
        }

        $teacher = User::where('role', 'instructor')->first() ?? $this->placeholderInstructor();

        $this->createCourse($teacher, [
            'title' => 'Intro to Web Development',
            'description' => 'HTML, CSS and a little JavaScript: build your first web page.',
            'language' => 'web',
        ], [
            [
                'title' => 'Your First HTML Page',
                'content' => "# Your First HTML Page\n\nEvery web page is built from **elements**. Try an `<h1>` heading and a `<p>` paragraph.",
                'task' => [
                    'title' => 'Hello, Web',
                    'instructions' => 'Create a page with an h1 heading that says "Hello, Web" and a paragraph about yourself.',
                    'requirements' => 'Must contain an <h1> with the text "Hello, Web" and at least one <p> element.',
                    'starter_code' => "<!-- Write your HTML here -->\n",
                ],
            ],
            [
                'title' => 'Lists and Links',
                'content' => "# Lists and Links\n\nUse `<ul>` with `<li>` items for a list, and `<a href=\"...\">` for a link.",
                'task' => [
                    'title' => 'My Favourite Sites',
                    'instructions' => 'Make a bulleted list of three websites you like. Each item must be a link.',
                    'requirements' => 'Must contain a <ul> with at least three <li> items, each containing an <a> with an href.',
                    'starter_code' => "<h1>My favourite sites</h1>\n",
                ],
            ],
        ]);

        $this->createCourse($teacher, [
            'title' => 'Python Basics',
            'description' => 'Variables, loops and functions, one small program at a time.',
            'language' => 'python',
        ], [
            [
                'title' => 'Variables and print()',
                'content' => "# Variables and print()\n\nA variable is a name for a value:\n\n```python\nname = \"Ada\"\nprint(name)\n```",
                'task' => [
                    'title' => 'Greet Yourself',
                    'instructions' => 'Store your name in a variable and print "Hello, <your name>!".',
                    'requirements' => 'Must use a variable and call print(). Output must start with "Hello,".',
                    'starter_code' => "# Write your Python here\n",
                ],
            ],
            [
                'title' => 'Loops',
                'content' => "# Loops\n\n`for` repeats code for each item:\n\n```python\nfor i in range(3):\n    print(i)\n```",
                'task' => [
                    'title' => 'Count to Ten',
                    'instructions' => 'Print the numbers from 1 to 10, one per line, using a loop.',
                    'requirements' => 'Must use a for or while loop (not ten print calls). Output is 1 to 10, one number per line.',
                    'starter_code' => "# Use a loop here\n",
                ],
            ],
        ]);

        $this->createCourse($teacher, [
            'title' => 'JavaScript Fundamentals',
            'description' => 'Values, functions and arrays in modern JavaScript.',
            'language' => 'javascript',
        ], [
            [
                'title' => 'Functions',
                'content' => "# Functions\n\nA function wraps code you can reuse:\n\n```js\nfunction double(n) {\n  return n * 2\n}\nconsole.log(double(4))\n```",
                'task' => [
                    'title' => 'Square It',
                    'instructions' => 'Write a function square(n) that returns n * n, then print square(5).',
                    'requirements' => 'Must define a function named square that returns n * n, and must log 25.',
                    'starter_code' => "function square(n) {\n  // your code\n}\n\nconsole.log(square(5))\n",
                ],
            ],
        ]);
    }

    private function createCourse(User $teacher, array $course, array $lessons): void
    {
        $course = Course::create($course + ['instructor_id' => $teacher->id, 'is_published' => true]);

        foreach ($lessons as $i => $lesson) {
            $created = $course->lessons()->create([
                'title' => $lesson['title'],
                'position' => $i + 1,
                'content' => $lesson['content'],
            ]);
            $created->assignment()->create($lesson['task']);
        }
    }

    // Used only when nobody has been made an instructor yet (this account cannot log in)
    private function placeholderInstructor(): User
    {
        $teacher = new User;
        $teacher->forceFill([
            'name' => 'Dr. Demo Instructor',
            'email' => 'instructor@demo.test',
            'role' => 'instructor',
        ])->save();

        return $teacher;
    }
}

# NCTU Learn

A learning platform for programming courses. Instructors write lessons with small coding tasks;
students read the lesson, write and **run their code in the browser**, then submit it and get a
**score and feedback from AI (Claude)** within seconds. The instructor can review every submission
and correct the AI's score.

## Features

**Students**
- Sign up, log in, reset a forgotten password
- Browse the catalog (filter by language), enroll and unenroll
- Lesson workspace: lesson text, code editor and output side by side (resizable)
- Run Python, JavaScript or HTML/CSS in the browser, including `input()` / `prompt()`
- Drafts are saved automatically in the browser
- Submit code → AI score and feedback → instructor's comment
- Progress per course and best score per lesson

**Instructors**
- Create, edit, publish and delete courses
- Add lessons in Markdown (with preview), each with an optional coding task
- See every student's submissions for a task and override the score with a comment

## Tech stack

| Part | Technology |
|---|---|
| Frontend | React 19, Vite, Tailwind CSS, CodeMirror |
| Backend | Laravel 13 (JSON API only), PHP 8.4 |
| Database | SQLite (MySQL also works) |
| Login | Firebase Authentication |
| Running code | Web Worker (JavaScript), Pyodide (Python in the browser), sandboxed iframe (HTML) |
| AI grading | Claude API via the official Anthropic PHP SDK |

## How it works

```mermaid
flowchart LR
    B[React app<br/>in the browser] -- "1. log in" --> F[Firebase Auth]
    F -- "ID token" --> B
    B -- "2. /api/... with Bearer token" --> L[Laravel API]
    L -- "checks token signature<br/>with Google's public keys" --> L
    L <--> D[(SQLite)]
    L -- "3. grade submission" --> C[Claude API]
    B -- "runs student code locally" --> W[Web Worker / Pyodide / iframe]
```

1. **Login.** Firebase handles passwords. The browser sends the Firebase ID token with every API
   request, and `app/Http/Middleware/FirebaseAuth.php` verifies it with Google's public keys.
   Our `users` table stores the profile and the role (`student` or `instructor`).
2. **Permissions** are checked on the server in every controller method, using helpers on the
   `Course` model: `isTaughtBy()`, `hasStudent()` and `canBeOpenedBy()`.
3. **Running code** happens in the student's browser, never on our server. A Web Worker runs
   JavaScript and Python, so an infinite loop can't freeze the page and is stopped after 10 seconds.
   HTML runs inside a sandboxed iframe.
4. **Grading.** `POST /api/assignments/{id}/submissions` saves the code as `pending` and answers right
   away. After the response is sent, `app/Services/AiGrader.php` sends the task, the grading
   requirements and the code to Claude, and saves the score and feedback. The page checks every
   2 seconds until the status changes. If the AI is unavailable, the submission is marked `failed`
   and waits for the instructor.

### Data model

```mermaid
erDiagram
    users ||--o{ courses : "teaches (instructor_id)"
    users }o--o{ courses : "enrolls in (enrollments)"
    courses ||--o{ lessons : has
    lessons ||--o| assignments : "has 0 or 1 task"
    assignments ||--o{ submissions : receives
    users ||--o{ submissions : makes
```

A submission keeps the AI's result (`score`, `feedback`) and the instructor's correction
(`override_score`, `override_comment`). The final score is the instructor's if set, otherwise the AI's.

## Setup

**You need:** PHP 8.4+, Composer, Node.js 20+, a [Firebase](https://console.firebase.google.com)
project with Email/Password sign-in enabled, and a [Claude API key](https://platform.claude.com).

### 1. Backend (`/backend`)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Fill in `.env`:

```
FIREBASE_PROJECT_ID=your-firebase-project-id
ANTHROPIC_API_KEY=your-claude-api-key
```

Start it: `php artisan serve` (runs on http://127.0.0.1:8000).

### 2. Frontend (`/frontend`)

```bash
cd frontend
npm install
cp .env.example .env
```

Fill in `.env` with your Firebase web app config (Firebase console → Project settings → Your apps),
then run `npm run dev` and open http://localhost:5173. Vite forwards `/api` to the backend.

### 3. Demo data and the first instructor

Everyone signs up as a student. To make someone an instructor:

1. Sign up in the app with the instructor's email.
2. `php artisan app:make-instructor instructor@example.com`
3. `php artisan db:seed` adds three demo courses owned by that instructor.

## API

All routes are under `/api` and need `Authorization: Bearer <Firebase ID token>`.

| Method | Route | Who |
|---|---|---|
| GET | `/me` | logged in |
| POST | `/register` | logged in (creates the student profile) |
| GET | `/courses` | everyone: published courses |
| GET | `/my-courses` | student: enrolled courses + progress |
| GET | `/teaching` | instructor: own courses |
| POST | `/courses` | instructor |
| GET / PUT / DELETE | `/courses/{id}` | GET: everyone (published) · PUT/DELETE: the course instructor |
| POST / DELETE | `/courses/{id}/enroll` | student |
| POST | `/courses/{id}/lessons` | the course instructor |
| GET | `/lessons/{id}` | the course instructor and enrolled students |
| PUT / DELETE | `/lessons/{id}` | the course instructor |
| GET | `/assignments/{id}/submissions` | student: own · instructor: all |
| POST | `/assignments/{id}/submissions` | enrolled student (max 10 a minute) |
| PATCH | `/submissions/{id}` | the course instructor (override score/comment) |

Errors come back as JSON `{ "message": "..." }` with the usual status codes
(401 not logged in, 403 not allowed, 404 not found, 422 invalid input, 429 too many requests).

## Tests

```bash
cd backend && php artisan test     # API feature tests
cd frontend && npm run lint && npm run build
```

The backend tests sign their own Firebase-style tokens with a test-only key
(`backend/tests/Fixtures`), so they need no internet and no Firebase project.
Claude is replaced by a fake answer in the tests.

## Project structure

```
backend/
  app/Http/Controllers/    Auth, Course, Lesson, Submission controllers
  app/Http/Middleware/     FirebaseAuth: verifies the login token
  app/Models/              User, Course, Lesson, Assignment, Submission
  app/Services/AiGrader.php  asks Claude to grade a submission
  database/migrations/     the database schema
  database/seeders/        demo courses
  routes/api.php           all API routes
  routes/console.php       php artisan app:make-instructor
  tests/Feature/           API tests
frontend/
  src/pages/               one file per screen (teach/ = instructor screens)
  src/components/          reusable pieces (editor, output, cards, form fields)
  src/lib/                 API helper, code runner, submissions hook
  public/runner-worker.js  runs JavaScript / Python off the main thread
  public/stdin-sw.js       lets running code wait for the student's input
```

## Design decisions (good to explain)

- **Why Firebase for login?** We don't store or hash passwords ourselves, and password reset comes for free.
- **Why run code in the browser?** No server can be crashed or hacked by student code, and it costs nothing.
- **Why can the instructor override the AI?** The AI can be wrong, and a student could try to trick it
  with a comment in the code. The prompt tells Claude to ignore such instructions, and the instructor has the last word.
- **Why can't instructors run student code?** Code that runs on the instructor's page could misuse the
  instructor's login. The review page shows the code as plain text only.
- **Why does grading run after the response?** A Claude request takes a few seconds; the student sees
  "Grading…" right away instead of a frozen page, and we don't need a separate queue worker.

## Troubleshooting

- **Internet is required:** Firebase, Google's public keys, Pyodide (loaded from a CDN) and Claude are online services.
- **"Login service unavailable" (503) on Windows:** PHP can't verify HTTPS certificates. Download
  [cacert.pem](https://curl.se/ca/cacert.pem) and set `curl.cainfo` and `openssl.cafile` to it in `php.ini`.
- **Submissions stay "Waiting for instructor":** check `ANTHROPIC_API_KEY` in `backend/.env` and
  `backend/storage/logs/laravel.log`.

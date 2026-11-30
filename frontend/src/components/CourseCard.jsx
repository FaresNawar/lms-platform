import { Link } from 'react-router-dom'
import { languageLabels } from '../lib/languages'

const plural = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`

function Progress({ done, total }) {
    const percent = total ? Math.round((done / total) * 100) : 0
    return (
        <div className="mt-4">
            <div className="mb-1 flex justify-between text-xs text-slate-400">
                <span>Progress</span>
                <span>
                    {done} / {total} tasks
                </span>
            </div>
            <div className="h-1.5 rounded-full bg-slate-700" role="progressbar" aria-valuenow={percent} aria-valuemin={0} aria-valuemax={100}>
                <div className="h-full rounded-full bg-emerald-400" style={{ width: `${percent}%` }} />
            </div>
        </div>
    )
}

// `to` overrides the link (instructors open the course editor instead)
export default function CourseCard({ course, to }) {
    const teaching = course.is_published !== undefined

    return (
        <Link
            to={to ?? `/courses/${course.id}`}
            className="block rounded-xl border border-slate-700 bg-slate-800 p-5 transition hover:border-emerald-400"
        >
            <div className="mb-3 flex items-center justify-between">
                <span className="rounded-full bg-emerald-400/10 px-2 py-0.5 text-xs font-medium text-emerald-300">
                    {languageLabels[course.language] ?? course.language}
                </span>
                {teaching ? (
                    <span className={`text-xs ${course.is_published ? 'text-emerald-300' : 'text-amber-300'}`}>
                        {course.is_published ? 'Published' : 'Draft'}
                    </span>
                ) : (
                    course.enrolled && <span className="text-xs text-slate-400">Enrolled ✓</span>
                )}
            </div>
            <h3 className="text-lg font-semibold text-slate-100">{course.title}</h3>
            <p className="mt-1 line-clamp-2 text-sm text-slate-400">{course.description}</p>
            <p className="mt-4 text-xs text-slate-500">
                {teaching ? plural(course.students_count, 'student') : course.instructor} · {plural(course.lessons_count, 'lesson')}
            </p>
            {course.tasks_count > 0 && <Progress done={course.tasks_done} total={course.tasks_count} />}
        </Link>
    )
}

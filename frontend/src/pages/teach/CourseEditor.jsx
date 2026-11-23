import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api } from '../../lib/api'
import Field from '../../components/Field'

const empty = { title: '', description: '', language: 'python', is_published: false }

// Create a course (/teach/courses/new) or edit one and its lessons (/teach/courses/:id)
export default function CourseEditor() {
    const { id } = useParams()
    const isNew = !id
    const navigate = useNavigate()
    const [form, setForm] = useState(isNew ? empty : null)
    const [lessons, setLessons] = useState([])
    const [error, setError] = useState('')
    const [notice, setNotice] = useState('')
    const [busy, setBusy] = useState(false)

    useEffect(() => {
        if (isNew) return
        api(`/api/courses/${id}`)
            .then((c) => {
                if (!c.is_owner) throw new Error('Only the course instructor can edit this course.')
                setForm({ title: c.title, description: c.description ?? '', language: c.language, is_published: c.is_published })
                setLessons(c.lessons)
            })
            .catch((e) => setError(e.message))
    }, [id, isNew])

    const set = (key) => (e) => setForm({ ...form, [key]: e.target.value })

    async function save(e) {
        e.preventDefault()
        setError('')
        setNotice('')
        setBusy(true)
        try {
            if (isNew) {
                const created = await api('/api/courses', { method: 'POST', body: form })
                navigate(`/teach/courses/${created.id}`, { replace: true })
            } else {
                await api(`/api/courses/${id}`, { method: 'PUT', body: form })
                setNotice('Saved.')
            }
        } catch (e) {
            setError(e.message)
        } finally {
            setBusy(false)
        }
    }

    async function deleteCourse() {
        if (!window.confirm('Delete this course with all its lessons and student submissions? This cannot be undone.')) return
        try {
            await api(`/api/courses/${id}`, { method: 'DELETE' })
            navigate('/dashboard')
        } catch (e) {
            setError(e.message)
        }
    }

    async function deleteLesson(lesson) {
        if (!window.confirm(`Delete "${lesson.title}" and its submissions?`)) return
        try {
            await api(`/api/lessons/${lesson.id}`, { method: 'DELETE' })
            setLessons(lessons.filter((l) => l.id !== lesson.id))
        } catch (e) {
            setError(e.message)
        }
    }

    if (!form) return error ? <p className="text-red-400">{error}</p> : <p className="text-slate-400">Loading…</p>

    return (
        <>
            <h1 className="mb-6 text-2xl font-bold">{isNew ? 'New course' : 'Edit course'}</h1>

            <form onSubmit={save} className="max-w-2xl space-y-4">
                <Field label="Title" value={form.title} onChange={set('title')} required maxLength={150} />
                <Field label="Description" as="textarea" rows={3} value={form.description} onChange={set('description')} />
                <Field
                    label="Language"
                    as="select"
                    value={form.language}
                    onChange={set('language')}
                    hint="Decides the editor and how students' code runs."
                >
                    <option value="python">Python</option>
                    <option value="javascript">JavaScript</option>
                    <option value="web">Web (HTML/CSS/JS)</option>
                </Field>
                <label className="flex items-center gap-2 text-sm text-slate-300">
                    <input
                        type="checkbox"
                        checked={form.is_published}
                        onChange={(e) => setForm({ ...form, is_published: e.target.checked })}
                    />
                    Published (students can see it in the catalog)
                </label>

                {error && <p role="alert" className="text-sm text-red-400">{error}</p>}
                {notice && <p className="text-sm text-emerald-300">{notice}</p>}

                <div className="flex gap-3">
                    <button disabled={busy} className="rounded-lg bg-emerald-500 px-5 py-2 font-semibold text-slate-900 hover:bg-emerald-400 disabled:opacity-50">
                        {busy ? 'Saving…' : isNew ? 'Create course' : 'Save'}
                    </button>
                    {!isNew && (
                        <Link to={`/courses/${id}`} className="rounded-lg border border-slate-700 px-5 py-2 hover:bg-slate-800">
                            View as student
                        </Link>
                    )}
                </div>
            </form>

            {!isNew && (
                <>
                    <div className="mb-3 mt-10 flex items-center justify-between">
                        <h2 className="text-xl font-semibold">Lessons</h2>
                        <Link
                            to={`/teach/courses/${id}/lessons/new`}
                            className="rounded-lg bg-emerald-500 px-4 py-1.5 text-sm font-semibold text-slate-900 hover:bg-emerald-400"
                        >
                            + Add lesson
                        </Link>
                    </div>

                    {lessons.length === 0 ? (
                        <p className="text-slate-400">No lessons yet.</p>
                    ) : (
                        <ol className="space-y-2">
                            {lessons.map((l, i) => (
                                <li key={l.id} className="flex items-center gap-3 rounded-lg border border-slate-700 bg-slate-800 px-4 py-3">
                                    <span className="text-slate-500">{i + 1}.</span>
                                    <span className="flex-1">{l.title}</span>
                                    {l.assignment_id && (
                                        <Link to={`/teach/lessons/${l.id}/submissions`} className="text-sm text-emerald-400 hover:underline">
                                            Submissions
                                        </Link>
                                    )}
                                    <Link to={`/teach/lessons/${l.id}`} className="text-sm text-slate-300 hover:underline">
                                        Edit
                                    </Link>
                                    <button onClick={() => deleteLesson(l)} className="text-sm text-slate-500 hover:text-red-400">
                                        Delete
                                    </button>
                                </li>
                            ))}
                        </ol>
                    )}

                    <button onClick={deleteCourse} className="mt-10 text-sm text-slate-500 underline hover:text-red-400">
                        Delete this course
                    </button>
                </>
            )}
        </>
    )
}

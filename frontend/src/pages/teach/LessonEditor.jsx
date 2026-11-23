import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import ReactMarkdown from 'react-markdown'
import { api } from '../../lib/api'
import Field from '../../components/Field'

const emptyTask = { title: '', instructions: '', requirements: '', starter_code: '', max_score: 100 }

// Add a lesson (/teach/courses/:courseId/lessons/new) or edit one (/teach/lessons/:id).
// The lesson text and its optional coding task are saved together.
export default function LessonEditor() {
    const { id, courseId: newInCourse } = useParams()
    const isNew = !id
    const navigate = useNavigate()
    const [courseId, setCourseId] = useState(newInCourse)
    const [form, setForm] = useState(isNew ? { title: '', content: '' } : null)
    const [task, setTask] = useState(null) // null = this lesson has no coding task
    const [hadTask, setHadTask] = useState(false)
    const [preview, setPreview] = useState(false)
    const [error, setError] = useState('')
    const [busy, setBusy] = useState(false)

    useEffect(() => {
        if (isNew) return
        api(`/api/lessons/${id}`)
            .then((l) => {
                if (!l.is_owner) throw new Error('Only the course instructor can edit this lesson.')
                setCourseId(l.course.id)
                setForm({ title: l.title, content: l.content ?? '' })
                if (l.assignment) {
                    const { title, instructions, requirements, starter_code, max_score } = l.assignment
                    setTask({ title, instructions, requirements: requirements ?? '', starter_code: starter_code ?? '', max_score })
                    setHadTask(true)
                }
            })
            .catch((e) => setError(e.message))
    }, [id, isNew])

    const set = (key) => (e) => setForm({ ...form, [key]: e.target.value })
    const setTaskField = (key) => (e) => setTask({ ...task, [key]: e.target.value })

    function toggleTask(on) {
        if (!on && hadTask && !window.confirm('Removing the task also deletes all its student submissions when you save. Continue?')) return
        setTask(on ? emptyTask : null)
    }

    async function save(e) {
        e.preventDefault()
        setError('')
        setBusy(true)
        const body = { ...form, assignment: task && { ...task, max_score: Number(task.max_score) } }
        try {
            if (isNew) await api(`/api/courses/${courseId}/lessons`, { method: 'POST', body })
            else await api(`/api/lessons/${id}`, { method: 'PUT', body })
            navigate(`/teach/courses/${courseId}`)
        } catch (e) {
            setError(e.message)
            setBusy(false)
        }
    }

    if (!form) return error ? <p className="text-red-400">{error}</p> : <p className="text-slate-400">Loading…</p>

    return (
        <>
            <Link to={`/teach/courses/${courseId}`} className="text-sm text-slate-400 hover:text-emerald-300">
                ← Back to course
            </Link>
            <h1 className="mb-6 mt-2 text-2xl font-bold">{isNew ? 'New lesson' : 'Edit lesson'}</h1>

            <form onSubmit={save} className="max-w-3xl space-y-4">
                <Field label="Title" value={form.title} onChange={set('title')} required maxLength={150} />

                <div>
                    <div className="mb-1 flex items-center justify-between text-sm text-slate-300">
                        <span>Lesson text (Markdown)</span>
                        <button type="button" onClick={() => setPreview(!preview)} className="text-emerald-400 hover:underline">
                            {preview ? 'Edit' : 'Preview'}
                        </button>
                    </div>
                    {preview ? (
                        <article className="prose prose-invert min-h-48 max-w-none rounded-lg border border-slate-700 p-4">
                            <ReactMarkdown>{form.content}</ReactMarkdown>
                        </article>
                    ) : (
                        <Field
                            label=""
                            as="textarea"
                            rows={12}
                            value={form.content}
                            onChange={set('content')}
                            aria-label="Lesson text"
                            placeholder={'# Heading\n\nExplain the idea, then show an example:\n\n```python\nprint("hi")\n```'}
                            className="font-mono"
                        />
                    )}
                </div>

                <label className="flex items-center gap-2 text-sm text-slate-300">
                    <input type="checkbox" checked={task !== null} onChange={(e) => toggleTask(e.target.checked)} />
                    This lesson has a coding task (graded by AI)
                </label>

                {task && (
                    <fieldset className="space-y-4 rounded-xl border border-emerald-400/30 bg-emerald-400/5 p-4">
                        <legend className="px-1 text-sm font-semibold text-emerald-300">Coding task</legend>
                        <Field label="Task title" value={task.title} onChange={setTaskField('title')} required maxLength={150} />
                        <Field
                            label="Instructions (shown to students)"
                            as="textarea"
                            rows={3}
                            value={task.instructions}
                            onChange={setTaskField('instructions')}
                            required
                        />
                        <Field
                            label="Grading requirements"
                            as="textarea"
                            rows={3}
                            value={task.requirements}
                            onChange={setTaskField('requirements')}
                            hint="The AI grades against these. Students can see them too, so they know what is expected."
                        />
                        <Field
                            label="Starter code"
                            as="textarea"
                            rows={4}
                            value={task.starter_code}
                            onChange={setTaskField('starter_code')}
                            className="font-mono"
                        />
                        <Field label="Max score" type="number" min={1} max={1000} value={task.max_score} onChange={setTaskField('max_score')} required />
                    </fieldset>
                )}

                {error && <p role="alert" className="text-sm text-red-400">{error}</p>}

                <button disabled={busy} className="rounded-lg bg-emerald-500 px-5 py-2 font-semibold text-slate-900 hover:bg-emerald-400 disabled:opacity-50">
                    {busy ? 'Saving…' : 'Save lesson'}
                </button>
            </form>
        </>
    )
}

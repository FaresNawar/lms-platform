import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api } from '../../lib/api'
import SubmissionCard from '../../components/SubmissionCard'
import { inputClass } from '../../components/Field'

// The instructor can correct the AI's score and add a comment
function ReviewForm({ submission, maxScore, onSaved }) {
    const [score, setScore] = useState(submission.override_score ?? '')
    const [comment, setComment] = useState(submission.override_comment ?? '')
    const [busy, setBusy] = useState(false)
    const [error, setError] = useState('')

    async function save(e) {
        e.preventDefault()
        setBusy(true)
        setError('')
        try {
            const updated = await api(`/api/submissions/${submission.id}`, {
                method: 'PATCH',
                body: { override_score: score === '' ? null : Number(score), override_comment: comment || null },
            })
            onSaved(updated)
        } catch (e) {
            setError(e.message)
        } finally {
            setBusy(false)
        }
    }

    return (
        <form onSubmit={save} className="mt-3 flex flex-wrap items-end gap-2 border-t border-slate-700 pt-3">
            <label className="text-xs text-slate-400">
                Your score (empty = keep AI score)
                <input type="number" min={0} max={maxScore} value={score} onChange={(e) => setScore(e.target.value)} className={`${inputClass} mt-1 w-28`} />
            </label>
            <label className="min-w-48 flex-1 text-xs text-slate-400">
                Comment for the student
                <input value={comment} onChange={(e) => setComment(e.target.value)} maxLength={2000} className={`${inputClass} mt-1`} />
            </label>
            <button disabled={busy} className="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-emerald-400 disabled:opacity-50">
                {busy ? 'Saving…' : 'Save review'}
            </button>
            {error && <p className="w-full text-sm text-red-400">{error}</p>}
        </form>
    )
}

// /teach/lessons/:id/submissions: every student's submission for this lesson's task
export default function Submissions() {
    const { id } = useParams()
    const [lesson, setLesson] = useState(null)
    const [items, setItems] = useState(null)
    const [error, setError] = useState('')

    useEffect(() => {
        api(`/api/lessons/${id}`)
            .then((l) => {
                if (!l.assignment) throw new Error('This lesson has no coding task.')
                setLesson(l)
                return api(`/api/assignments/${l.assignment.id}/submissions`)
            })
            .then(setItems)
            .catch((e) => setError(e.message))
    }, [id])

    if (error) return <p className="text-red-400">{error}</p>
    if (!items) return <p className="text-slate-400">Loading…</p>

    const a = lesson.assignment
    const replace = (updated) => setItems(items.map((s) => (s.id === updated.id ? updated : s)))

    return (
        <>
            <Link to={`/teach/courses/${lesson.course.id}`} className="text-sm text-slate-400 hover:text-emerald-300">
                ← {lesson.course.title}
            </Link>
            <h1 className="mt-2 text-2xl font-bold">Submissions: {a.title}</h1>
            <p className="mb-6 mt-1 text-sm text-slate-500">
                {lesson.title} · {items.length} submission{items.length === 1 ? '' : 's'}
            </p>

            {items.length === 0 ? (
                <p className="text-slate-400">No submissions yet.</p>
            ) : (
                <div className="space-y-4">
                    {items.map((s) => (
                        <SubmissionCard key={s.id} submission={s} maxScore={a.max_score} showStudent>
                            {/* The code is shown as text only: never run students' code on the instructor's account */}
                            <pre className="mt-3 max-h-72 overflow-auto rounded bg-slate-950 p-3 font-mono text-xs text-slate-200">{s.code}</pre>
                            <ReviewForm key={s.id} submission={s} maxScore={a.max_score} onSaved={replace} />
                        </SubmissionCard>
                    ))}
                </div>
            )}
        </>
    )
}

import { useCallback, useEffect, useState } from 'react'
import { api } from './api'

const POLL_MS = 2000

// Loads my submissions for one task, submits new code, and refreshes the list
// every 2 seconds while the AI is still grading a submission.
export function useSubmissions(assignmentId) {
    const [items, setItems] = useState([])
    const [submitting, setSubmitting] = useState(false)
    const [error, setError] = useState('')

    const url = `/api/assignments/${assignmentId}/submissions`

    const load = useCallback(() => api(url).then(setItems).catch((e) => setError(e.message)), [url])

    useEffect(() => {
        if (assignmentId) load()
    }, [assignmentId, load])

    const grading = items.some((s) => s.status === 'pending')

    useEffect(() => {
        if (!grading) return
        const timer = setTimeout(load, POLL_MS)
        return () => clearTimeout(timer)
    }, [grading, items, load])

    async function submit(code) {
        setError('')
        setSubmitting(true)
        try {
            const created = await api(url, { method: 'POST', body: { code } })
            setItems((prev) => [created, ...prev])
        } catch (e) {
            setError(e.status === 429 ? 'Too many submissions. Wait a minute and try again.' : e.message)
        } finally {
            setSubmitting(false)
        }
    }

    return { items, submit, submitting, grading, error }
}

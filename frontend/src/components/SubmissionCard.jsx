// One graded (or grading) submission. Used by students on the lesson page
// and by instructors on the review page (which passes `children` for the review form).
const statusText = {
    pending: 'Grading…',
    graded: 'Graded',
    failed: 'Waiting for instructor',
}

export default function SubmissionCard({ submission: s, maxScore, showStudent = false, children }) {
    return (
        <div className="rounded-lg border border-slate-700 bg-slate-800/60 p-3 text-sm">
            <div className="flex items-center justify-between gap-2">
                <span className="text-slate-400">
                    {showStudent && <span className="mr-2 font-medium text-slate-200">{s.student}</span>}
                    {new Date(s.created_at).toLocaleString()}
                </span>
                {s.score !== null ? (
                    <span className="font-semibold text-emerald-300">
                        {s.score} / {maxScore}
                    </span>
                ) : (
                    <span className={s.status === 'pending' ? 'animate-pulse text-amber-300' : 'text-slate-400'}>
                        {statusText[s.status]}
                    </span>
                )}
            </div>

            {s.feedback && (
                <p className="mt-2 whitespace-pre-wrap text-slate-300">
                    <span className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        {s.status === 'failed' ? 'Note · ' : 'AI feedback · '}
                    </span>
                    {s.feedback}
                </p>
            )}
            {s.override_comment && (
                <p className="mt-2 whitespace-pre-wrap text-slate-300">
                    <span className="text-xs font-semibold uppercase tracking-wide text-emerald-400">Instructor · </span>
                    {s.override_comment}
                </p>
            )}
            {s.override_score !== null && s.ai_score !== null && s.override_score !== s.ai_score && (
                <p className="mt-1 text-xs text-slate-500">The instructor changed the AI score ({s.ai_score}).</p>
            )}

            {children}
        </div>
    )
}

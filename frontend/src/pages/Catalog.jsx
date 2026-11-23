import { useEffect, useState } from 'react'
import { api } from '../lib/api'
import CourseCard from '../components/CourseCard'
import { languageLabels } from '../lib/languages'

export default function Catalog() {
    const [courses, setCourses] = useState(null)
    const [error, setError] = useState('')
    const [language, setLanguage] = useState('all')

    useEffect(() => {
        api('/api/courses').then(setCourses).catch((e) => setError(e.message))
    }, [])

    if (error) return <p className="text-red-400">{error}</p>
    if (!courses) return <p className="text-slate-400">Loading courses…</p>

    const shown = language === 'all' ? courses : courses.filter((c) => c.language === language)
    const filterBtn = (value) =>
        `rounded-full px-3 py-1 text-sm ${language === value ? 'bg-emerald-400 text-slate-900' : 'border border-slate-700 text-slate-400 hover:text-slate-100'}`

    return (
        <>
            <h1 className="mb-4 text-2xl font-bold">Course catalog</h1>

            <div className="mb-6 flex flex-wrap gap-2" role="group" aria-label="Filter by language">
                {['all', ...Object.keys(languageLabels)].map((value) => (
                    <button key={value} onClick={() => setLanguage(value)} className={filterBtn(value)} aria-pressed={language === value}>
                        {value === 'all' ? 'All' : languageLabels[value]}
                    </button>
                ))}
            </div>

            {shown.length === 0 ? (
                <p className="text-slate-400">No courses here yet.</p>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {shown.map((c) => (
                        <CourseCard key={c.id} course={c} />
                    ))}
                </div>
            )}
        </>
    )
}

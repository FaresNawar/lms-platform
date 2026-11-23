import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../lib/api'
import { useAuth } from '../context/AuthContext'
import CourseCard from '../components/CourseCard'

function CourseGrid({ courses, linkFor, empty }) {
    if (courses === null) return <p className="text-slate-400">Loading…</p>
    if (courses.length === 0) return <p className="text-slate-400">{empty}</p>

    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {courses.map((c) => (
                <CourseCard key={c.id} course={c} to={linkFor?.(c)} />
            ))}
        </div>
    )
}

export default function Dashboard() {
    const { profile } = useAuth()
    const isStudent = profile.role === 'student'
    const [courses, setCourses] = useState(null)
    const [error, setError] = useState('')

    useEffect(() => {
        api(isStudent ? '/api/my-courses' : '/api/teaching')
            .then(setCourses)
            .catch((e) => setError(e.message))
    }, [isStudent])

    return (
        <>
            <h1 className="text-2xl font-bold">Hi, {profile.name}</h1>
            {error && <p className="mt-4 text-red-400">{error}</p>}

            {isStudent ? (
                <>
                    <h2 className="mb-4 mt-8 text-lg font-semibold text-slate-300">My courses</h2>
                    <CourseGrid
                        courses={courses}
                        empty={
                            <>
                                You haven't enrolled in anything yet.{' '}
                                <Link to="/courses" className="text-emerald-400 hover:underline">
                                    Browse the catalog
                                </Link>
                            </>
                        }
                    />
                </>
            ) : (
                <>
                    <div className="mb-4 mt-8 flex items-center justify-between">
                        <h2 className="text-lg font-semibold text-slate-300">Courses I teach</h2>
                        <Link
                            to="/teach/courses/new"
                            className="rounded-lg bg-emerald-500 px-4 py-1.5 text-sm font-semibold text-slate-900 hover:bg-emerald-400"
                        >
                            + New course
                        </Link>
                    </div>
                    <CourseGrid courses={courses} linkFor={(c) => `/teach/courses/${c.id}`} empty="Create your first course to get started." />
                </>
            )}
        </>
    )
}

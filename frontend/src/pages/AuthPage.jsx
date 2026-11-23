import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { sendPasswordResetEmail } from 'firebase/auth'
import { auth } from '../lib/firebase'
import { useAuth } from '../context/AuthContext'
import Field from '../components/Field'

function friendly(err) {
    const map = {
        'auth/invalid-credential': 'Wrong email or password.',
        'auth/email-already-in-use': 'That email is already registered.',
        'auth/weak-password': 'Password must be at least 6 characters.',
        'auth/invalid-email': 'That email address looks invalid.',
        'auth/missing-email': 'Type your email first.',
        'auth/too-many-requests': 'Too many attempts. Try again in a bit.',
    }
    return map[err.code] || err.message || 'Something went wrong.'
}

export default function AuthPage({ mode }) {
    const isSignup = mode === 'signup'
    const { login, signup } = useAuth()
    const navigate = useNavigate()
    const [form, setForm] = useState({ name: '', email: '', password: '' })
    const [error, setError] = useState('')
    const [notice, setNotice] = useState('')
    const [busy, setBusy] = useState(false)

    const set = (key) => (e) => setForm({ ...form, [key]: e.target.value })

    async function onSubmit(e) {
        e.preventDefault()
        setError('')
        setNotice('')
        setBusy(true)
        try {
            if (isSignup) await signup(form)
            else await login(form.email, form.password)
            navigate('/dashboard')
        } catch (err) {
            setError(friendly(err))
        } finally {
            setBusy(false)
        }
    }

    async function resetPassword() {
        setError('')
        setNotice('')
        try {
            await sendPasswordResetEmail(auth, form.email)
            setNotice('If that email has an account, a reset link is on its way.')
        } catch (err) {
            setError(friendly(err))
        }
    }

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-900 p-4 text-slate-100">
            <form onSubmit={onSubmit} className="w-full max-w-sm space-y-4 rounded-xl bg-slate-800 p-8 shadow-lg">
                <h1 className="text-2xl font-bold text-emerald-400">
                    {isSignup ? 'Create your student account' : 'Welcome back'}
                </h1>

                {isSignup && <Field label="Full name" value={form.name} onChange={set('name')} autoComplete="name" required />}
                <Field label="Email" type="email" value={form.email} onChange={set('email')} autoComplete="email" required />
                <Field
                    label="Password"
                    type="password"
                    value={form.password}
                    onChange={set('password')}
                    autoComplete={isSignup ? 'new-password' : 'current-password'}
                    required
                />

                {error && <p role="alert" className="text-sm text-red-400">{error}</p>}
                {notice && <p className="text-sm text-emerald-300">{notice}</p>}

                <button
                    disabled={busy}
                    className="w-full rounded-lg bg-emerald-500 py-2 font-semibold text-slate-900 hover:bg-emerald-400 disabled:opacity-50"
                >
                    {busy ? 'Please wait…' : isSignup ? 'Sign up' : 'Log in'}
                </button>

                {!isSignup && (
                    <button type="button" onClick={resetPassword} className="w-full text-sm text-slate-400 hover:text-emerald-300">
                        Forgot your password?
                    </button>
                )}

                <p className="text-center text-sm text-slate-400">
                    {isSignup ? 'Already have an account? ' : 'New here? '}
                    <Link className="text-emerald-400 hover:underline" to={isSignup ? '/login' : '/signup'}>
                        {isSignup ? 'Log in' : 'Sign up'}
                    </Link>
                </p>
            </form>
        </div>
    )
}

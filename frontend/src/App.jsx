import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'
import { AuthProvider, useAuth } from './context/AuthContext'
import Layout from './components/Layout'
import AuthPage from './pages/AuthPage'
import Dashboard from './pages/Dashboard'
import Catalog from './pages/Catalog'
import CourseDetail from './pages/CourseDetail'
import Lesson from './pages/Lesson'
import CourseEditor from './pages/teach/CourseEditor'
import LessonEditor from './pages/teach/LessonEditor'
import Submissions from './pages/teach/Submissions'

function Splash() {
  return <div className="flex min-h-screen items-center justify-center bg-slate-900 text-slate-400">Loading…</div>
}

// `role` limits a page to one role (the API checks permissions again)
function Protected({ role, children }) {
  const { profile, loading } = useAuth()
  if (loading) return <Splash />
  if (!profile) return <Navigate to="/login" replace />
  if (role && profile.role !== role) return <Navigate to="/dashboard" replace />
  return children
}

function GuestOnly({ children }) {
  const { profile, loading } = useAuth()
  if (loading) return <Splash />
  return profile ? <Navigate to="/dashboard" replace /> : children
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <Routes>
          <Route path="/login" element={<GuestOnly><AuthPage mode="login" /></GuestOnly>} />
          <Route path="/signup" element={<GuestOnly><AuthPage mode="signup" /></GuestOnly>} />

          {/* Workspace: no navbar, full screen */}
          <Route path="/lessons/:id" element={<Protected><Lesson /></Protected>} />

          <Route element={<Protected><Layout /></Protected>}>
            <Route path="/dashboard" element={<Dashboard />} />
            <Route path="/courses" element={<Catalog />} />
            <Route path="/courses/:id" element={<CourseDetail />} />

            {/* Instructor tools */}
            <Route path="/teach/courses/new" element={<Protected role="instructor"><CourseEditor /></Protected>} />
            <Route path="/teach/courses/:id" element={<Protected role="instructor"><CourseEditor /></Protected>} />
            <Route path="/teach/courses/:courseId/lessons/new" element={<Protected role="instructor"><LessonEditor /></Protected>} />
            <Route path="/teach/lessons/:id" element={<Protected role="instructor"><LessonEditor /></Protected>} />
            <Route path="/teach/lessons/:id/submissions" element={<Protected role="instructor"><Submissions /></Protected>} />
          </Route>

          <Route path="*" element={<Navigate to="/dashboard" replace />} />
        </Routes>
      </AuthProvider>
    </BrowserRouter>
  )
}

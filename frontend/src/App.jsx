import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { Link, Navigate, NavLink, Outlet, Route, Routes, useLocation } from 'react-router'
import { api } from './api.js'
import { AppContext, useApp } from './app-context.js'
import { ErrorNote } from './components/ui.jsx'
import Account from './pages/Account.jsx'
import Admin from './pages/Admin.jsx'
import Login from './pages/Login.jsx'
import OneTimeLink from './pages/OneTimeLink.jsx'
import Overview from './pages/Overview.jsx'
import Visit from './pages/Visit.jsx'
import VisitForm from './pages/VisitForm.jsx'

export default function App() {
  const [user, setUser] = useState(undefined) // undefined: still asking the server
  const [error, setError] = useState(null)
  const [toast, setToast] = useState(null)
  const timer = useRef()

  /** notify('Visit deleted.', { label: 'Undo', run: () => ... }) */
  const notify = useCallback((text, action = null) => {
    clearTimeout(timer.current)
    setToast({ text, action })
    timer.current = setTimeout(() => setToast(null), action ? 10000 : 5000)
  }, [])

  useEffect(() => {
    api.get('auth/me').then((data) => setUser(data.user), setError)
    const loggedOut = () => setUser(null)
    window.addEventListener('iris:logged-out', loggedOut)
    return () => window.removeEventListener('iris:logged-out', loggedOut)
  }, [])

  const context = useMemo(() => ({ user, setUser, notify }), [user, notify])

  if (error) return <main className="narrow"><ErrorNote error={error} /></main>
  if (user === undefined) return null

  return (
    <AppContext value={context}>
      <Routes>
        <Route path="/login" element={<Login />} />
        <Route path="/accept-invite" element={<OneTimeLink kind="invitation" />} />
        <Route path="/reset-password" element={<OneTimeLink kind="reset" />} />
        <Route element={<Private />}>
          <Route path="/" element={<Overview />} />
          <Route path="/visits/new" element={<VisitForm key="new" />} />
          <Route path="/visits/:id" element={<Visit />} />
          <Route path="/visits/:id/edit" element={<VisitForm key="edit" />} />
          <Route path="/account" element={<Account />} />
          {/* Hiding this is only tidiness. The server checks the role on every request. */}
          {user?.role === 'admin' && <Route path="/people" element={<Admin />} />}
          <Route path="*" element={<main className="narrow"><h1>Page not found</h1><Link to="/">Go to your overview</Link></main>} />
        </Route>
      </Routes>
      <div role="status" className="toast-area">
        {toast && (
          <div className="toast">
            {toast.text}
            {toast.action && (
              <button onClick={() => { setToast(null); toast.action.run() }}>{toast.action.label}</button>
            )}
          </div>
        )}
      </div>
    </AppContext>
  )
}

/** Wraps the pages that need a login, and draws the navigation around them. */
function Private() {
  const { user } = useApp()
  const { pathname } = useLocation()

  useEffect(() => { window.scrollTo(0, 0) }, [pathname])

  if (!user) return <Navigate to="/login" replace />

  return (
    <>
      <header className="top">
        <Link to="/" className="brand"><img src="/iris.svg" alt="" width="32" height="32" />Iris</Link>
        <nav aria-label="Main">
          <NavLink to="/" end>Overview</NavLink>
          {user.role === 'admin' && <NavLink to="/people">People</NavLink>}
          <NavLink to="/account">Account</NavLink>
        </nav>
      </header>
      <Outlet />
    </>
  )
}

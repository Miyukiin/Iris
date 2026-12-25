import { useState } from 'react'
import { Navigate } from 'react-router'
import { api } from '../api.js'
import { useApp } from '../app-context.js'
import { ErrorNote, Field } from '../components/ui.jsx'

export default function Login() {
  const { user, setUser } = useApp()
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  if (user) return <Navigate to="/" replace />

  async function submit(event) {
    event.preventDefault()
    const form = Object.fromEntries(new FormData(event.currentTarget))
    setBusy(true)
    setError(null)
    try {
      setUser((await api.post('auth/login', form)).user)
    } catch (e) {
      setError(e)
      setBusy(false)
    }
  }

  return (
    <Gate title="Log in to Iris">
      <form onSubmit={submit}>
        <ErrorNote error={error} />
        <Field label="Email" name="email" type="email" autoComplete="username" required autoFocus />
        <Field label="Password" name="password" type="password" autoComplete="current-password" required />
        <button className="primary" disabled={busy}>{busy ? 'Logging in…' : 'Log in'}</button>
      </form>
      <p className="hint">Accounts are by invitation. Forgot your password? Ask your administrator for a reset link.</p>
    </Gate>
  )
}

/** The page frame for people who are not logged in. */
export function Gate({ title, children }) {
  return (
    <main className="gate">
      <div className="gate-art" aria-hidden="true">
        <svg viewBox="0 0 400 400" preserveAspectRatio="xMidYMid meet">
          <circle cx="200" cy="200" r="190" className="eye-outer" />
          {Array.from({ length: 72 }, (_, i) => (
            <path
              key={i} transform={`rotate(${i * 5} 200 200)`} className={i % 3 ? 'fibre' : 'fibre bright'}
              d={`M200 ${132 - (i % 4) * 4} Q${206 + (i % 5) * 2} 90 200 ${34 + (i % 7) * 6}`}
            />
          ))}
          <circle cx="200" cy="200" r="78" className="eye-ring" />
          <circle cx="200" cy="200" r="66" className="eye-pupil" />
          <circle cx="168" cy="166" r="17" className="eye-light" />
        </svg>
      </div>
      <section>
        <h1>{title}</h1>
        {children}
      </section>
    </main>
  )
}

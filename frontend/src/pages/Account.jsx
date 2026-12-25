import { useState } from 'react'
import { api } from '../api.js'
import { useApp } from '../app-context.js'
import ThemeCards from '../components/ThemeCards.jsx'
import { ErrorNote, Field } from '../components/ui.jsx'
import { currentTheme, setTheme } from '../theme.js'

export default function Account() {
  const { user, setUser, notify } = useApp()
  const [error, setError] = useState(null)
  const [theme, showTheme] = useState(currentTheme)

  async function changePassword(event) {
    event.preventDefault()
    const form = event.currentTarget
    setError(null)
    try {
      await api.post('auth/password', Object.fromEntries(new FormData(form)))
      form.reset()
      notify('Password changed. Your other devices have been logged out.')
    } catch (e) {
      setError(e)
    }
  }

  function changeTheme(choice) {
    setTheme(choice)
    showTheme(choice)
  }

  const logout = () => api.post('auth/logout').then(() => setUser(null), (e) => notify(e.message))

  return (
    <main className="narrow">
      <h1>Account</h1>
      <p>{user.display_name} · {user.email}</p>
      <button onClick={logout}>Log out</button>

      <section>
        <h2>Appearance</h2>
        <ThemeCards value={theme} onChange={changeTheme} />
        <p className="hint">System follows your device. The choice is saved in this browser only.</p>
      </section>

      <section>
        <h2>Take your data with you</h2>
        <p>Your whole history, as a PDF to print or show your doctor, or as a CSV file for a spreadsheet.</p>
        <div className="actions">
          <a className="button" href="/api/export/pdf">Download PDF</a>
          <a className="button" href="/api/export/csv">Download CSV</a>
        </div>
      </section>

      <section>
        <h2>Change password</h2>
        <form onSubmit={changePassword}>
          <ErrorNote error={error} />
          <input type="text" name="username" autoComplete="username" value={user.email} readOnly hidden />
          <Field label="Current password" name="current_password" type="password" autoComplete="current-password" required error={error?.errors.current_password} />
          <Field label="New password" name="new_password" type="password" autoComplete="new-password" required minLength={10} hint="At least 10 characters." error={error?.errors.new_password} />
          <button className="primary">Change password</button>
        </form>
      </section>
    </main>
  )
}

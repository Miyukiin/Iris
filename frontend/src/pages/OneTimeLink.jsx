import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router'
import { api } from '../api.js'
import { useApp } from '../app-context.js'
import { ErrorNote, Field } from '../components/ui.jsx'
import { Gate } from './Login.jsx'

const KINDS = {
  invitation: { title: 'Create your Iris account', check: 'invitations/check', send: 'invitations/accept', button: 'Create account' },
  reset: { title: 'Choose a new password', check: 'password-resets/check', send: 'password-resets/complete', button: 'Save new password' },
}

/**
 * The page behind invitation and password-reset links.
 *
 * The token comes after a # in the address. Browsers keep that part to
 * themselves, so the token never shows up in ngrok's or nginx's request logs.
 */
export default function OneTimeLink({ kind }) {
  const { title, check, send, button } = KINDS[kind]
  const { setUser, notify } = useApp()
  const navigate = useNavigate()
  const [token] = useState(() => new URLSearchParams(window.location.hash.slice(1)).get('token') ?? '')
  const [email, setEmail] = useState(null)
  const [invalid, setInvalid] = useState(null)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    api.post(check, { token }).then((data) => setEmail(data.email), setInvalid)
  }, [check, token])

  async function submit(event) {
    event.preventDefault()
    const form = Object.fromEntries(new FormData(event.currentTarget))
    setBusy(true)
    setError(null)
    try {
      const data = await api.post(send, { ...form, token })
      if (kind === 'invitation') {
        setUser(data.user)
        navigate('/', { replace: true })
      } else {
        notify(data.message)
        setUser(null)
        navigate('/login', { replace: true })
      }
    } catch (e) {
      setError(e)
      setBusy(false)
    }
  }

  if (invalid) return <Gate title={title}><ErrorNote error={invalid} /></Gate>
  if (email === null) return <Gate title={title}><p>Checking your link…</p></Gate>

  return (
    <Gate title={title}>
      <form onSubmit={submit}>
        <ErrorNote error={error} />
        <Field label="Email" value={email} readOnly autoComplete="username" />
        {kind === 'invitation' && (
          <Field label="Your name" name="display_name" autoComplete="name" required maxLength={100} error={error?.errors.display_name} />
        )}
        <Field
          label="Password" name="password" type="password" autoComplete="new-password" required minLength={10}
          hint="At least 10 characters. A few random words work well." error={error?.errors.password}
        />
        <button className="primary" disabled={busy}>{button}</button>
      </form>
    </Gate>
  )
}

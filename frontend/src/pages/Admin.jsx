import { useCallback, useEffect, useState } from 'react'
import { api } from '../api.js'
import { useApp } from '../app-context.js'
import { CopyLink, ErrorNote, Field } from '../components/ui.jsx'

const when = (iso) => new Date(iso.replace(' ', 'T')).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })

// window.location.origin is the address you are using right now. To send a link
// to someone else, open Iris through its ngrok address first.
const linkTo = (page, token) => `${window.location.origin}/${page}#token=${token}`
const isLocal = ['localhost', '127.0.0.1'].includes(window.location.hostname)

export default function Admin() {
  const { user, notify } = useApp()
  const [people, setPeople] = useState([])
  const [invitations, setInvitations] = useState([])
  const [link, setLink] = useState(null)
  const [error, setError] = useState(null)

  const load = useCallback(async () => {
    try {
      const [a, b] = await Promise.all([api.get('admin/users'), api.get('admin/invitations')])
      setPeople(a.users)
      setInvitations(b.invitations)
    } catch (e) {
      setError(e)
    }
  }, [])

  useEffect(() => { load() }, [load])

  async function invite(event) {
    event.preventDefault()
    const form = event.currentTarget
    const values = Object.fromEntries(new FormData(form))
    setError(null)
    try {
      const { token, expires_at } = await api.post('admin/invitations', values)
      setLink({ url: linkTo('accept-invite', token), text: `Send this link to ${values.email}. It works once, until ${when(expires_at)}, and is shown only now.` })
      form.reset()
      load()
    } catch (e) {
      setError(e)
    }
  }

  async function resetLink(person) {
    try {
      const { token, expires_at } = await api.post(`admin/users/${person.id}/reset-link`)
      setLink({ url: linkTo('reset-password', token), text: `Send this password-reset link to ${person.display_name}. It works once, until ${when(expires_at)}, and is shown only now.` })
      window.scrollTo({ top: 0 })
    } catch (e) {
      notify(e.message)
    }
  }

  const run = (promise) => promise.then(load, (e) => notify(e.message))

  return (
    <main className="page">
      <h1>People</h1>
      <p>You can manage accounts here. Everyone’s vision records stay private, also from you.</p>
      <ErrorNote error={error} />
      {link && (
        <CopyLink key={link.url} url={link.url}>
          {link.text}
          {isLocal && ' This address only works on this computer. To invite someone elsewhere, open Iris through your ngrok address and make the link there.'}
        </CopyLink>
      )}

      <section>
        <h2>Invite someone</h2>
        <form onSubmit={invite} className="fields">
          <Field label="Their email" name="email" type="email" required error={error?.errors?.email} />
          <Field label="Note for yourself (optional)" name="label" maxLength={100} />
          <button className="primary">Create invitation</button>
        </form>
        {invitations.length > 0 && (
          <ul className="plain">
            {invitations.map((i) => (
              <li key={i.id}>
                <b>{i.email}</b>
                <span>{i.label && `${i.label} · `}waiting until {when(i.expires_at)} · <button className="link" onClick={() => run(api.delete(`admin/invitations/${i.id}`))}>Withdraw</button></span>
              </li>
            ))}
          </ul>
        )}
      </section>

      <section>
        <h2>Accounts</h2>
        <ul className="plain">
          {people.map((p) => (
            <li key={p.id}>
              <b>{p.display_name}{p.id === user.id && ' (you)'}</b>
              <span>
                {p.email} · {p.role === 'admin' ? 'administrator' : 'user'}{!p.is_active && ' · deactivated'} · {p.last_login_at ? `last login ${when(p.last_login_at)}` : 'never logged in'}
              </span>
              {p.id !== user.id && (
                <div className="actions">
                  {p.is_active && <button onClick={() => resetLink(p)}>Password-reset link</button>}
                  <button onClick={() => run(api.patch(`admin/users/${p.id}`, { is_active: !p.is_active }))}>
                    {p.is_active ? 'Deactivate' : 'Reactivate'}
                  </button>
                </div>
              )}
            </li>
          ))}
        </ul>
      </section>
    </main>
  )
}

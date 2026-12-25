import { useId, useState } from 'react'

/** A label, an input and its error message, connected for screen readers. */
export function Field({ label, error, hint, as: Tag = 'input', className = '', children, ...props }) {
  const id = useId()
  return (
    <div className={`field ${className}`}>
      <label htmlFor={id}>{label}</label>
      <Tag
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={error || hint ? `${id}-note` : undefined}
        {...props}
      >
        {children}
      </Tag>
      {(error || hint) && <p id={`${id}-note`} className={error ? 'field-error' : 'hint'}>{error || hint}</p>}
    </div>
  )
}

export function ErrorNote({ error }) {
  return error ? <p role="alert" className="error-note">{error.message}</p> : null
}

/** Two or more choices of which exactly one is on. */
export function Switch({ label, options, value, onChange }) {
  return (
    <div className="switch" role="group" aria-label={label}>
      {Object.entries(options).map(([key, text]) => (
        <button key={key} type="button" aria-pressed={value === key} onClick={() => onChange(key)}>{text}</button>
      ))}
    </div>
  )
}

/** A freshly made one-time link, ready to copy. */
export function CopyLink({ url, children }) {
  const [copied, setCopied] = useState(false)

  async function copy(event) {
    const input = event.currentTarget.parentElement.querySelector('input')
    input.select()
    try {
      await navigator.clipboard.writeText(url)
      setCopied(true)
    } catch {
      setCopied(false) // Clipboard refused: the text is selected, so Ctrl+C works.
    }
  }

  return (
    <div className="copy-link" role="status">
      <p>{children}</p>
      <div>
        <input readOnly value={url} aria-label="Link" onFocus={(e) => e.target.select()} />
        <button type="button" className="primary" onClick={copy}>{copied ? 'Copied' : 'Copy link'}</button>
      </div>
    </div>
  )
}

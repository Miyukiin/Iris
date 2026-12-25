import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { api } from '../api.js'
import { useApp } from '../app-context.js'
import PrescriptionGuide from '../components/PrescriptionGuide.jsx'
import { ErrorNote, Field } from '../components/ui.jsx'
import { addYears, EYES, fileSize, LENSES, showDay, tidyPower, toDay } from '../format.js'

const POWERS = ['sphere', 'cylinder', 'add_power', 'prism', 'base_curve', 'diameter']
const LINE_FIELDS = ['sphere', 'cylinder', 'axis', 'add_power', 'prism', 'base', 'pd', 'base_curve', 'diameter', 'brand']
const EMPTY_LINE = Object.fromEntries(LINE_FIELDS.map((f) => [f, '']))
const EMPTY_ITEM = { type: 'glasses', brand_model: '', purchase_date: '', shop: '', cost: '' }

// Inputs always hold text, so the form state is text too. The server turns it
// into numbers and checks it.
const asText = (object, fields) => Object.fromEntries(fields.map((f) => [f, object[f] === null ? '' : String(object[f])]))

function linesFrom(record) {
  const lines = {}
  for (const lens of Object.keys(LENSES)) {
    for (const eye of Object.keys(EYES)) {
      const saved = record?.prescriptions.find((p) => p.lens_type === lens && p.eye === eye)
      const line = saved ? asText(saved, LINE_FIELDS) : { ...EMPTY_LINE }
      for (const f of POWERS) line[f] = tidyPower(line[f])
      lines[`${lens}.${eye}`] = line
    }
  }
  return lines
}

function formFrom(record) {
  return {
    ...asText(record ?? { visit_date: toDay(new Date()), clinic: '', doctor: '', notes: '', next_exam_due: '' },
      ['visit_date', 'clinic', 'doctor', 'notes', 'next_exam_due']),
    lines: linesFrom(record),
    eyewear: (record?.eyewear ?? []).map((e) => asText(e, Object.keys(EMPTY_ITEM))),
  }
}

export default function VisitForm() {
  const { id } = useParams()
  const { notify } = useApp()
  const navigate = useNavigate()
  const formElement = useRef(null)
  const [form, setForm] = useState(id ? null : formFrom(null))
  const [last, setLast] = useState(null) // the newest earlier visit, to copy from
  const [contacts, setContacts] = useState(false)
  const [files, setFiles] = useState([])
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const errors = error?.errors ?? {}

  useEffect(() => {
    if (id) {
      api.get(`records/${id}`).then(({ record }) => {
        setForm(formFrom(record))
        setContacts(record.prescriptions.some((p) => p.lens_type === 'contacts'))
      }, setError)
    } else {
      api.get('records').then(({ records }) => setLast(records.find((r) => r.prescriptions.length) ?? null), () => {})
    }
  }, [id])

  // After a refused save, jump to the first field with a problem.
  useEffect(() => {
    if (error) (formElement.current?.querySelector('[aria-invalid]') ?? formElement.current?.querySelector('[role=alert]'))?.focus()
  }, [error])

  if (!form) return <main className="page" aria-busy={!error}><ErrorNote error={error} /></main>

  const set = (field) => (event) => setForm({ ...form, [field]: event.target.value })
  const setLine = (key, field, value) =>
    setForm((f) => ({ ...f, lines: { ...f.lines, [key]: { ...f.lines[key], [field]: value } } }))
  const setItem = (index, field, value) =>
    setForm({ ...form, eyewear: form.eyewear.map((e, i) => (i === index ? { ...e, [field]: value } : e)) })

  function copyLast() {
    setForm({ ...form, clinic: form.clinic || last.clinic || '', doctor: form.doctor || last.doctor || '', lines: linesFrom(last) })
    setContacts(last.prescriptions.some((p) => p.lens_type === 'contacts'))
  }

  async function submit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)

    const { lines, ...rest } = form
    const body = {
      ...rest,
      prescriptions: Object.entries(lines)
        .filter(([key]) => contacts || key.startsWith('glasses'))
        .map(([key, line]) => {
          const [lens_type, eye] = key.split('.')
          const tidy = Object.fromEntries(POWERS.map((f) => [f, tidyPower(line[f])]))
          return { lens_type, eye, ...line, ...tidy }
        }),
    }

    let record
    try {
      record = (id ? await api.put(`records/${id}`, body) : await api.post('records', body)).record
    } catch (e) {
      setError(e)
      setBusy(false)
      return
    }

    // The visit is saved now. A scan that fails must not make it look lost.
    const failed = []
    for (const file of files) {
      try {
        await api.uploadScan(record.id, file)
      } catch (e) {
        failed.push(`${file.name}: ${e.message}`)
      }
    }

    navigate(`/visits/${record.id}`, { replace: true })
    notify(failed.length ? `Visit saved, but a scan was not. ${failed.join(' ')}` : 'Visit saved.')
  }

  return (
    <main className="page">
      <h1>{id ? 'Edit visit' : 'Add a visit'}</h1>
      <form onSubmit={submit} ref={formElement} noValidate>
        <ErrorNote error={error} />

        <section className="fields">
          <Field label="Visit date" type="date" value={form.visit_date} onChange={set('visit_date')} max={toDay(new Date())} error={errors.visit_date} />
          <Field label="Clinic" value={form.clinic} onChange={set('clinic')} maxLength={150} error={errors.clinic} />
          <Field label="Doctor" value={form.doctor} onChange={set('doctor')} maxLength={150} error={errors.doctor} />
        </section>

        <section><PrescriptionGuide /></section>

        <section>
          <div className="section-head">
            <h2>Glasses prescription</h2>
            {last && <button type="button" onClick={copyLast}>Copy from {showDay(last.visit_date)}</button>}
          </div>
          {errors.prescriptions && <p className="field-error">{errors.prescriptions}</p>}
          {Object.keys(EYES).map((eye) => (
            <Line key={eye} lens="glasses" eye={eye} line={form.lines[`glasses.${eye}`]} errors={errors} onChange={setLine} />
          ))}
          <p className="hint">
            Copy the numbers from your slip and keep the minus signs. PD is the distance from your nose to each pupil:
            if your slip has a single number such as 63, enter half of it (31.5) for each eye.
          </p>
        </section>

        <section>
          <label className="check">
            <input type="checkbox" checked={contacts} onChange={(e) => setContacts(e.target.checked)} />
            I also got a contact lens prescription
          </label>
          {contacts && (
            <>
              <h2>Contact lens prescription</h2>
              {Object.keys(EYES).map((eye) => (
                <Line key={eye} lens="contacts" eye={eye} line={form.lines[`contacts.${eye}`]} errors={errors} onChange={setLine} />
              ))}
            </>
          )}
        </section>

        <section>
          <h2>Eyewear bought</h2>
          {form.eyewear.map((item, i) => {
            const field = (name, label, props) => (
              <Field label={label} value={item[name]} onChange={(e) => setItem(i, name, e.target.value)} error={errors[`eyewear.${i}.${name}`]} {...props} />
            )
            return (
              <fieldset key={i} className="fields">
                <legend>Item {i + 1}</legend>
                {field('type', 'Type', { as: 'select', children: Object.entries(LENSES).map(([k, v]) => <option key={k} value={k}>{v}</option>) })}
                {field('brand_model', 'Brand and model', { maxLength: 150 })}
                {field('shop', 'Shop', { maxLength: 150 })}
                {field('purchase_date', 'Bought on', { type: 'date' })}
                {field('cost', 'Cost', { inputMode: 'decimal' })}
                <button type="button" onClick={() => setForm({ ...form, eyewear: form.eyewear.filter((_, n) => n !== i) })}>Remove</button>
              </fieldset>
            )
          })}
          <button type="button" onClick={() => setForm({ ...form, eyewear: [...form.eyewear, { ...EMPTY_ITEM, purchase_date: form.visit_date }] })}>
            Add glasses or contacts
          </button>
        </section>

        <section className="fields">
          <div>
            <Field label="Next exam due" type="date" value={form.next_exam_due} onChange={set('next_exam_due')} error={errors.next_exam_due} />
            {form.visit_date && (
              <p className="quick">
                {[1, 2].map((n) => (
                  <button key={n} type="button" className="link" onClick={() => setForm({ ...form, next_exam_due: addYears(form.visit_date, n) })}>
                    In {n} year{n > 1 ? 's' : ''}
                  </button>
                ))}
              </p>
            )}
          </div>
          <Field label="Notes" as="textarea" rows={4} className="wide" value={form.notes} onChange={set('notes')} maxLength={5000} error={errors.notes} />
        </section>

        {!id && (
          <section>
            <h2>Scans</h2>
            <ul className="plain">
              {files.map((f, i) => (
                <li key={i}><b>{f.name}</b><span>{fileSize(f.size)} · <button type="button" className="link" onClick={() => setFiles(files.filter((_, n) => n !== i))}>Remove</button></span></li>
              ))}
            </ul>
            <label className="button upload">
              Choose scans
              <input type="file" multiple accept="image/jpeg,image/png,application/pdf" onChange={(e) => { setFiles([...files, ...e.target.files]); e.target.value = '' }} />
            </label>
            <p className="hint">JPG, PNG or PDF, up to 5 MB each. You can also add them later.</p>
          </section>
        )}

        <div className="actions form-end">
          <button className="primary" disabled={busy}>{busy ? 'Saving…' : 'Save visit'}</button>
          <Link to={id ? `/visits/${id}` : '/'} className="button">Cancel</Link>
        </div>
      </form>
    </main>
  )
}

function Line({ lens, eye, line, errors, onChange }) {
  const key = `${lens}.${eye}`
  const field = (name, label, props) => (
    <Field
      label={label} value={line[name]} autoComplete="off" error={errors[`prescriptions.${key}.${name}`]}
      onChange={(e) => onChange(key, name, e.target.value)}
      onBlur={POWERS.includes(name) ? (e) => onChange(key, name, tidyPower(e.target.value)) : undefined}
      {...props}
    />
  )

  return (
    <fieldset className="fields rx">
      <legend className={eye}>{EYES[eye]} ({eye})</legend>
      {/* No numeric keyboard for the first two: the iPhone one has no minus key. */}
      {field('sphere', 'Sphere', { placeholder: '-2.25' })}
      {field('cylinder', 'Cylinder', { placeholder: '-0.50' })}
      {field('axis', 'Axis', { placeholder: '90', inputMode: 'numeric' })}
      {field('add_power', 'Add', { inputMode: 'decimal' })}
      {lens === 'glasses' ? (
        <>
          {field('prism', 'Prism', { inputMode: 'decimal' })}
          {field('base', 'Base', { as: 'select', children: ['', 'up', 'down', 'in', 'out'].map((b) => <option key={b} value={b}>{b || '–'}</option>) })}
          {field('pd', 'PD (mm)', { inputMode: 'decimal' })}
        </>
      ) : (
        <>
          {field('base_curve', 'Base curve', { inputMode: 'decimal' })}
          {field('diameter', 'Diameter', { inputMode: 'decimal' })}
          {field('brand', 'Brand', { maxLength: 100 })}
        </>
      )}
    </fieldset>
  )
}

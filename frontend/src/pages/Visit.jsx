import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { api } from '../api.js'
import { useApp } from '../app-context.js'
import { ErrorNote } from '../components/ui.jsx'
import { EYES, fileSize, LENSES, lineOf, money, power, showDay } from '../format.js'

const COLUMNS = {
  glasses: [['sphere', 'Sphere'], ['cylinder', 'Cylinder'], ['axis', 'Axis'], ['add_power', 'Add'], ['prism', 'Prism'], ['pd', 'PD']],
  contacts: [['sphere', 'Sphere'], ['cylinder', 'Cylinder'], ['axis', 'Axis'], ['add_power', 'Add'], ['base_curve', 'Base curve'], ['diameter', 'Diameter'], ['brand', 'Brand']],
}

export default function Visit() {
  const { id } = useParams()
  const { notify } = useApp()
  const navigate = useNavigate()
  const [record, setRecord] = useState(null)
  const [error, setError] = useState(null)

  useEffect(() => {
    api.get(`records/${id}`).then((data) => setRecord(data.record), setError)
  }, [id])

  async function remove() {
    try {
      await api.delete(`records/${id}`)
      navigate('/')
      notify('Visit deleted.', {
        label: 'Undo',
        run: () => api.post(`records/${id}/restore`).then(() => navigate(`/visits/${id}`), (e) => notify(e.message)),
      })
    } catch (e) {
      notify(e.message)
    }
  }

  if (error) return <main className="narrow"><h1>Visit not found</h1><ErrorNote error={error.status === 404 ? null : error} /><Link to="/">Go to your overview</Link></main>
  if (!record) return <main className="page" aria-busy="true" />

  return (
    <main className="page">
      <div className="section-head">
        <div>
          <h1>{showDay(record.visit_date)}</h1>
          <p>{[record.clinic, record.doctor].filter(Boolean).join(' · ')}</p>
        </div>
        <div className="actions">
          <Link to={`/visits/${id}/edit`} className="button primary">Edit</Link>
          <a href={`/api/export/pdf?record=${id}`} className="button">Download PDF</a>
          <button onClick={remove}>Delete</button>
        </div>
      </div>

      {Object.keys(LENSES).filter((lens) => record.prescriptions.some((p) => p.lens_type === lens)).map((lens) => (
        <section key={lens}>
          <h2>{LENSES[lens]}</h2>
          <div className="scroll">
            <table>
              <thead><tr><th>Eye</th>{COLUMNS[lens].map(([key, name]) => <th key={key}>{name}</th>)}</tr></thead>
              <tbody>
                {Object.keys(EYES).map((eye) => {
                  const line = lineOf(record, lens, eye)
                  return line && (
                    <tr key={eye}>
                      <th scope="row"><span className={eye}>{EYES[eye]}</span></th>
                      {COLUMNS[lens].map(([key]) => <td key={key}>{cell(key, line)}</td>)}
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        </section>
      ))}

      {record.eyewear.length > 0 && (
        <section>
          <h2>Eyewear bought</h2>
          <ul className="plain">
            {record.eyewear.map((e, i) => (
              <li key={i}>
                <b>{e.brand_model || LENSES[e.type]}</b>
                <span>{[e.brand_model && LENSES[e.type], e.shop, e.purchase_date && showDay(e.purchase_date), e.cost !== null && money(e.cost)].filter(Boolean).join(' · ')}</span>
              </li>
            ))}
          </ul>
        </section>
      )}

      {record.notes && <section><h2>Notes</h2><p className="notes">{record.notes}</p></section>}
      {record.next_exam_due && <section><h2>Next exam</h2><p>{showDay(record.next_exam_due)}</p></section>}

      <Scans record={record} onChange={(attachments) => setRecord({ ...record, attachments })} />
    </main>
  )
}

function cell(key, line) {
  const value = line[key]
  if (value === null) return '–'
  if (['sphere', 'cylinder', 'add_power'].includes(key)) return power(value)
  if (key === 'axis') return `${value}°`
  if (key === 'prism') return `${value} ${line.base ?? ''}`
  if (key === 'base_curve' || key === 'diameter') return value.toFixed(1)
  return value
}

function Scans({ record, onChange }) {
  const { notify } = useApp()
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function upload(event) {
    const files = [...event.target.files]
    event.target.value = ''
    setBusy(true)
    setError(null)
    let list = record.attachments
    try {
      for (const file of files) {
        list = [...list, (await api.uploadScan(record.id, file)).attachment]
        onChange(list)
      }
    } catch (e) {
      setError(e)
    }
    setBusy(false)
  }

  async function remove(scan) {
    if (!window.confirm(`Delete the scan "${scan.original_name}"?`)) return
    try {
      await api.delete(`attachments/${scan.id}`)
      onChange(record.attachments.filter((a) => a.id !== scan.id))
      notify('Scan deleted.')
    } catch (e) {
      setError(e)
    }
  }

  return (
    <section>
      <h2>Scans</h2>
      <ErrorNote error={error} />
      <ul className="scans">
        {record.attachments.map((a) => (
          <li key={a.id}>
            <a href={`/api/attachments/${a.id}`} target="_blank" rel="noreferrer">
              {a.mime_type.startsWith('image/')
                ? <img src={`/api/attachments/${a.id}`} alt="" loading="lazy" />
                : <span className="pdf-tile" aria-hidden="true">PDF</span>}
              <span>{a.original_name}</span>
            </a>
            <p>{fileSize(a.size)} · <a href={`/api/attachments/${a.id}?download=1`}>Download</a> · <button className="link" onClick={() => remove(a)}>Delete</button></p>
          </li>
        ))}
      </ul>
      <label className={`button upload ${busy ? 'busy' : ''}`}>
        {busy ? 'Uploading…' : 'Add scans'}
        <input type="file" multiple accept="image/jpeg,image/png,application/pdf" onChange={upload} disabled={busy} />
      </label>
      <p className="hint">Photos or PDFs of your prescription slip. JPG, PNG or PDF, up to 5 MB each.</p>
    </section>
  )
}

import { useEffect, useState } from 'react'
import { Link } from 'react-router'
import { api } from '../api.js'
import HistoryChart from '../components/HistoryChart.jsx'
import LensDial from '../components/LensDial.jsx'
import { ErrorNote, Switch } from '../components/ui.jsx'
import { examStatus, latestWith, LENSES, lineOf, power, rxText, showDay, showMonth } from '../format.js'

export default function Overview() {
  const [records, setRecords] = useState(null)
  const [error, setError] = useState(null)
  const [chosenLens, setLens] = useState(null)
  const [field, setField] = useState('sphere')

  useEffect(() => {
    api.get('records').then((data) => setRecords(data.records), setError)
  }, [])

  if (error) return <main className="narrow"><ErrorNote error={error} /></main>
  if (!records) return <main className="hero" aria-busy="true" />

  const available = Object.keys(LENSES).filter((lens) => latestWith(records, lens))
  const lens = chosenLens ?? available[0] ?? 'glasses'
  const current = latestWith(records, lens)
  const previous = current && latestWith(records.slice(records.indexOf(current) + 1), lens)
  const exam = examStatus(records[0]?.next_exam_due)

  return (
    <main>
      <section className="hero">
        <div className="hero-text">
          <h1>{current ? `Your prescription since ${showMonth(current.visit_date)}` : 'Start your vision history'}</h1>
          {current
            ? <Change current={current} previous={previous} lens={lens} />
            : <p>Add your latest eye exam first, then older ones whenever you find the slips. Your prescription and how it changes will show up here.</p>}
          {exam && <p className={exam.urgent ? 'exam urgent' : 'exam'}>{exam.text}</p>}
          <div className="actions">
            <Link to="/visits/new" className="button primary">Add a visit</Link>
            {available.length > 1 && <Switch label="Lens type" options={LENSES} value={lens} onChange={setLens} />}
          </div>
        </div>
        <div className="dials">
          <LensDial eye="OD" line={lineOf(current, lens, 'OD')} />
          <LensDial eye="OS" line={lineOf(current, lens, 'OS')} />
        </div>
      </section>

      {records.length > 0 && (
        <>
          <section className="page">
            <div className="section-head">
              <h2>How your eyes changed</h2>
              <Switch label="Value to show" options={{ sphere: 'Sphere', cylinder: 'Cylinder' }} value={field} onChange={setField} />
            </div>
            <HistoryChart records={records} lens={lens} field={field} />
          </section>

          <section className="page">
            <h2>Visits</h2>
            <ul className="visits">
              {records.map((r) => <VisitRow key={r.id} record={r} />)}
            </ul>
          </section>
        </>
      )}
    </main>
  )
}

function Change({ current, previous, lens }) {
  if (!previous) return <p>From your visit on {showDay(current.visit_date)}.</p>

  const changes = ['OD', 'OS'].map((eye) => {
    const [now, before] = [lineOf(current, lens, eye)?.sphere, lineOf(previous, lens, eye)?.sphere]
    return now == null || before == null ? null : now - before
  })
  const words = (change) => (change === null ? 'not comparable' : change === 0 ? 'no change' : power(change))

  return (
    <p>
      Sphere compared with {showMonth(previous.visit_date)}: right eye {words(changes[0])}, left eye {words(changes[1])}.
    </p>
  )
}

function VisitRow({ record }) {
  const lens = record.prescriptions[0]?.lens_type
  const scans = record.attachments.length
  return (
    <li>
      <Link to={`/visits/${record.id}`}>
        <span className="visit-date">{showDay(record.visit_date)}</span>
        <span className="visit-place">{record.clinic || record.doctor || 'No clinic noted'}</span>
        {lens
          ? <span className="visit-rx"><span className="OD">Right {rxText(lineOf(record, 'glasses', 'OD') ?? lineOf(record, 'contacts', 'OD'))}</span>
              <span className="OS">Left {rxText(lineOf(record, 'glasses', 'OS') ?? lineOf(record, 'contacts', 'OS'))}</span></span>
          : <span className="visit-rx">No prescription</span>}
        <span className="visit-scans">{scans > 0 && `${scans} scan${scans > 1 ? 's' : ''}`}</span>
      </Link>
    </li>
  )
}

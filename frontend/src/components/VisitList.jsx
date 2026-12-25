import { useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router'
import { filterVisits, isFiltering, NO_FILTERS } from '../filter.js'
import { LENSES, lineOf, rxText, showDay } from '../format.js'
import { Field } from './ui.jsx'

/** All visits, newest first, with search and filters. */
export default function VisitList({ records }) {
  const navigate = useNavigate()
  const location = useLocation()
  const [filters, setFilters] = useState(location.state?.filters ?? NO_FILTERS)

  // The copy in the browser history brings the filters back when you open a
  // visit and return. Not in the address: that would end up in server logs.
  function change(next) {
    setFilters(next)
    navigate('.', { replace: true, state: { filters: next } })
  }

  const set = (name) => (e) => change({ ...filters, [name]: e.target.value })
  const found = filterVisits(records, filters)
  const filtering = isFiltering(filters)

  return (
    <section className="page">
      <h2>Visits</h2>
      <div className="fields filters" role="search">
        <Field label="Search" type="search" placeholder="Clinic, doctor, notes, brand" value={filters.text} onChange={set('text')} />
        <Field label="From" type="date" max={filters.to || undefined} value={filters.from} onChange={set('from')} />
        <Field label="To" type="date" min={filters.from || undefined} value={filters.to} onChange={set('to')} />
        <Field label="Type" as="select" value={filters.type} onChange={set('type')}>
          <option value="">All</option>
          {Object.entries(LENSES).map(([key, text]) => <option key={key} value={key}>{text}</option>)}
        </Field>
      </div>
      <div className="filter-result">
        <p role="status">{filtering && `${found.length} of ${records.length} visits`}</p>
        {filtering && <button type="button" className="link" onClick={() => change(NO_FILTERS)}>Clear filters</button>}
      </div>
      {found.length > 0
        ? <ul className="visits">{found.map((r) => <VisitRow key={r.id} record={r} />)}</ul>
        : <p className="empty">No visits match these filters.</p>}
    </section>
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

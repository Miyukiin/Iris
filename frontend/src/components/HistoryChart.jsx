import { useEffect, useRef, useState } from 'react'
import { EYES, lineOf, parseDay, power, showDay } from '../format.js'

const HEIGHT = 280
const PAD = { top: 16, right: 20, bottom: 32, left: 52 }

/** Sphere or cylinder over the years, one line per eye. */
export default function HistoryChart({ records, lens, field }) {
  const box = useRef(null)
  const [width, setWidth] = useState(0)
  const [active, setActive] = useState(null)

  useEffect(() => {
    const observer = new ResizeObserver(([entry]) => setWidth(entry.contentRect.width))
    observer.observe(box.current)
    return () => observer.disconnect()
  }, [])

  // Oldest first, and only visits that have this value for at least one eye.
  const visits = [...records].reverse()
    .map((r) => ({
      id: r.id,
      day: r.visit_date,
      time: parseDay(r.visit_date).getTime(),
      OD: lineOf(r, lens, 'OD')?.[field] ?? null,
      OS: lineOf(r, lens, 'OS')?.[field] ?? null,
    }))
    .filter((v) => v.OD !== null || v.OS !== null)

  const spansTime = visits.length > 1 && visits[0].time < visits.at(-1).time

  return (
    <div ref={box} className="chart">
      {spansTime
        ? width > 0 && <Plot {...{ visits, width, active, setActive, field }} />
        : <p className="empty">The line appears once two visits on different days have this value.</p>}
    </div>
  )
}

function Plot({ visits, width, active, setActive, field }) {
  const values = visits.flatMap((v) => [v.OD, v.OS]).filter((v) => v !== null)
  const spread = Math.max(...values) - Math.min(...values)
  const step = spread <= 1.5 ? 0.5 : spread <= 4 ? 1 : spread <= 10 ? 2 : 5
  const low = Math.floor(Math.min(...values) / step - 0.25) * step
  const high = Math.ceil(Math.max(...values) / step + 0.25) * step
  const [start, end] = [visits[0].time, visits.at(-1).time]

  const x = (time) => PAD.left + 10 + ((time - start) / (end - start)) * (width - PAD.left - PAD.right - 20)
  const y = (value) => PAD.top + ((high - value) / (high - low)) * (HEIGHT - PAD.top - PAD.bottom)

  const rows = Array.from({ length: Math.round((high - low) / step) + 1 }, (_, i) => low + i * step)

  // A label on 1 January, thinned out so labels never touch. When the visits
  // are all in one year, label the first and last visit instead.
  let years = []
  for (let year = new Date(start).getFullYear() + 1; new Date(year, 0, 1) <= end; year++) years.push(year)
  const every = Math.ceil(years.length / Math.max(1, Math.floor((width - 80) / 56)))
  years = years.filter((_, i) => i % every === 0)
  const columns = years.length
    ? years.map((year) => ({ at: x(new Date(year, 0, 1).getTime()), text: year, anchor: 'middle' }))
    : [visits[0], visits.at(-1)].map((v, i) => ({ at: x(v.time), text: showDay(v.day), anchor: i ? 'end' : 'start' }))

  const line = (eye) => visits.filter((v) => v[eye] !== null).map((v, i) => `${i ? 'L' : 'M'}${x(v.time)},${y(v[eye])}`).join('')

  function follow(event) {
    const at = event.clientX - event.currentTarget.getBoundingClientRect().left
    const near = visits.reduce((best, v) => (Math.abs(x(v.time) - at) < Math.abs(x(best.time) - at) ? v : best))
    setActive(near.id)
  }

  const shown = visits.find((v) => v.id === active)

  return (
    <>
      <ul className="legend">
        {Object.entries(EYES).map(([eye, name]) => <li key={eye} className={eye}>{name}</li>)}
      </ul>
      <div className="plot">
        <svg
          width={width} height={HEIGHT} role="img"
          aria-label={`${field} over time. The same numbers are in the list of visits below.`}
          onPointerMove={follow} onPointerDown={follow} onPointerLeave={() => setActive(null)}
        >
          {rows.map((v) => (
            <g key={v}>
              <line x1={PAD.left} x2={width - PAD.right} y1={y(v)} y2={y(v)} className={v === 0 ? 'zero' : 'grid'} />
              <text x={PAD.left - 10} y={y(v)} className="tick" textAnchor="end" dominantBaseline="middle">{power(v)}</text>
            </g>
          ))}
          {columns.map((c) => <text key={c.text} x={c.at} y={HEIGHT - 8} className="tick" textAnchor={c.anchor}>{c.text}</text>)}
          {shown && <line x1={x(shown.time)} x2={x(shown.time)} y1={PAD.top} y2={HEIGHT - PAD.bottom} className="cross" />}
          {['OD', 'OS'].map((eye) => (
            <g key={eye} className={eye}>
              <path d={line(eye)} />
              {visits.filter((v) => v[eye] !== null).map((v) => (
                <circle key={v.id} cx={x(v.time)} cy={y(v[eye])} r={v.id === active ? 6 : 4.5} />
              ))}
            </g>
          ))}
        </svg>
        {shown && (
          <div className="tip" style={{ left: Math.min(Math.max(x(shown.time), 90), width - 90) }}>
            <b>{showDay(shown.day)}</b>
            <span className="OD">Right {power(shown.OD)}</span>
            <span className="OS">Left {power(shown.OS)}</span>
          </div>
        )}
      </div>
    </>
  )
}

import { EYES, power } from '../format.js'

/**
 * One eye's prescription, drawn like the round lens holder opticians use.
 * The scale runs from 0 to 180 degrees, counter-clockwise from the right, and
 * the yellow marks show the axis of the cylinder.
 */
export default function LensDial({ eye, line }) {
  const point = (degrees, radius) => {
    const angle = (degrees * Math.PI) / 180
    return [130 + radius * Math.cos(angle), 130 - radius * Math.sin(angle)]
  }
  const mark = (degrees, from, to) => {
    const [x1, y1] = point(degrees, from)
    const [x2, y2] = point(degrees, to)
    return { x1, y1, x2, y2 }
  }
  const ticks = Array.from({ length: 19 }, (_, i) => i * 10)
  const hasAxis = Boolean(line?.cylinder)

  return (
    <figure className="dial">
      <svg viewBox="0 0 260 260" aria-hidden="true">
        <circle cx="130" cy="130" r="124" className="dial-rim" />
        <circle cx="130" cy="130" r="89" className="dial-glass" />
        <path d="M66 98 A72 72 0 0 1 98 66" className="dial-shine" />
        {ticks.map((d) => (
          <line key={d} {...mark(d, 91, d % 30 === 0 ? 98 : 95)} className="dial-tick" />
        ))}
        {[0, 30, 60, 90, 120, 150, 180].map((d) => {
          const [x, y] = point(d, 110)
          return <text key={d} x={x} y={y} className={d % 90 ? 'dial-number minor' : 'dial-number'}>{d}</text>
        })}
        {hasAxis && [line.axis, line.axis + 180].map((d) => (
          <line key={d} {...mark(d, 58, 89)} className="dial-axis" />
        ))}
        <text x="130" y="131" className="dial-power">{line ? power(line.sphere) : '–'}</text>
        <text x="130" y="162" className="dial-unit">sphere</text>
      </svg>
      <figcaption>
        <h2>{EYES[eye]} <abbr title={eye === 'OD' ? 'oculus dexter' : 'oculus sinister'}>{eye}</abbr></h2>
        <dl>
          <div className="only-spoken"><dt>Sphere</dt><dd>{power(line?.sphere)}</dd></div>
          <div><dt>Cylinder</dt><dd>{power(line?.cylinder)}</dd></div>
          <div><dt>Axis</dt><dd>{line?.axis != null ? `${line.axis}°` : '–'}</dd></div>
          {line?.add_power != null && <div><dt>Add</dt><dd>{power(line.add_power)}</dd></div>}
        </dl>
      </figcaption>
    </figure>
  )
}

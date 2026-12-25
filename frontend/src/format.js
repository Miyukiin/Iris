// Turning stored values into readable text, and typed text into values.

export const EYES = { OD: 'Right eye', OS: 'Left eye' }
export const LENSES = { glasses: 'Glasses', contacts: 'Contact lenses' }

/** -2.5 becomes "−2.50", 0 becomes "0.00". Optometrists always write the sign. */
export function power(value) {
  if (value === null || value === undefined) return '–'
  const sign = value < 0 ? '−' : value > 0 ? '+' : ''
  return sign + Math.abs(value).toFixed(2)
}

/** The usual shorthand: sphere / cylinder × axis, then add. */
export function rxText(line) {
  if (!line) return '–'
  let text = power(line.sphere)
  if (line.cylinder) text += ` / ${power(line.cylinder)} × ${line.axis}`
  if (line.add_power) text += ` add ${power(line.add_power)}`
  return text
}

/**
 * "2025-03-10" as a local date. Do not use new Date("2025-03-10") for this: it
 * means midnight in London, which is still the day before in the Americas.
 */
export function parseDay(day) {
  const [y, m, d] = day.split('-').map(Number)
  return new Date(y, m - 1, d)
}

export function toDay(date) {
  const two = (n) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${two(date.getMonth() + 1)}-${two(date.getDate())}`
}

export const showDay = (day) =>
  parseDay(day).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })

export const showMonth = (day) => parseDay(day).toLocaleDateString('en-GB', { month: 'short', year: 'numeric' })

export function addYears(day, years) {
  const date = parseDay(day)
  date.setFullYear(date.getFullYear() + years)
  return toDay(date)
}

/** How the next exam should be announced, or null when there is nothing to say. */
export function examStatus(due, today = toDay(new Date())) {
  if (!due) return null
  const days = Math.round((parseDay(due) - parseDay(today)) / 86400000)
  if (days < 0) return { urgent: true, text: `Your eye exam was due on ${showDay(due)}` }
  if (days === 0) return { urgent: true, text: 'Your eye exam is due today' }
  if (days <= 30) return { urgent: true, text: `Eye exam due in ${days} day${days === 1 ? '' : 's'}, on ${showDay(due)}` }
  return { urgent: false, text: `Next eye exam: ${showDay(due)}` }
}

/** Tidies what someone typed: "−2.5" becomes "-2.50". Leaves anything odd alone. */
export function tidyPower(text) {
  const clean = text.trim().replace(/[−–]/g, '-').replace(',', '.')
  if (/^(pl|plano)$/i.test(clean)) return '0.00'
  if (!/^[+-]?\d{0,2}(\.\d{0,2})?$/.test(clean) || !/\d/.test(clean)) return clean
  const number = Number(clean)
  return (number > 0 && clean.startsWith('+') ? '+' : '') + number.toFixed(2)
}

export const fileSize = (bytes) =>
  bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`

export const money = (amount) =>
  amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

/** The newest visit (list is newest first) that has a prescription for this lens type. */
export const latestWith = (records, lens) => records.find((r) => r.prescriptions.some((p) => p.lens_type === lens))

export const lineOf = (record, lens, eye) =>
  record?.prescriptions.find((p) => p.lens_type === lens && p.eye === eye)

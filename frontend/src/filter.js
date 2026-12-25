// Search and filters for the list of visits. The overview already holds every
// visit, so this runs in the browser and search words never reach a server log.

export const NO_FILTERS = { text: '', from: '', to: '', type: '' }

export const isFiltering = (filters) => Object.values(filters).some((value) => value.trim() !== '')

/** Lower case without accents, so "munoz" finds "Muñoz". */
const plain = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase()

/** The visits that match every filter that is filled in, in their original order. */
export function filterVisits(records, { text, from, to, type }) {
  const words = plain(text).split(/\s+/).filter(Boolean)

  return records.filter((r) => {
    // Days are "YYYY-MM-DD", so comparing them as text is comparing dates.
    if (from && r.visit_date < from) return false
    if (to && r.visit_date > to) return false
    if (type && !r.eyewear.some((e) => e.type === type) && !r.prescriptions.some((p) => p.lens_type === type)) return false

    const searched = plain([
      r.clinic, r.doctor, r.notes,
      ...r.eyewear.flatMap((e) => [e.brand_model, e.shop]),
      ...r.prescriptions.map((p) => p.brand),
    ].filter(Boolean).join('\n'))

    return words.every((word) => searched.includes(word))
  })
}

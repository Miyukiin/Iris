import test from 'node:test'
import assert from 'node:assert/strict'
import { filterVisits, isFiltering, NO_FILTERS } from './filter.js'

const visit = (id, visit_date, more = {}) =>
  ({ id, visit_date, clinic: null, doctor: null, notes: null, eyewear: [], prescriptions: [], ...more })

const visits = [
  visit(4, '2025-03-10', { clinic: 'Vista Clinic', doctor: 'Dr Muñoz', prescriptions: [{ lens_type: 'glasses', brand: null }] }),
  visit(3, '2024-03-10', { clinic: 'Vista Clinic', prescriptions: [{ lens_type: 'contacts', brand: 'Acuvue' }] }),
  visit(2, '2023-03-10', { clinic: 'City Eyes', eyewear: [{ type: 'contacts', brand_model: null, shop: 'Lens Shop' }] }),
  visit(1, '2022-03-10', { notes: 'Headaches when reading' }),
]

const ids = (filters) => filterVisits(visits, { ...NO_FILTERS, ...filters }).map((r) => r.id)

test('without filters every visit is shown, in the same order', () => assert.deepEqual(ids({}), [4, 3, 2, 1]))

test('text looks at clinic, doctor, notes, brands and shops', () => {
  assert.deepEqual(ids({ text: 'vista' }), [4, 3])
  assert.deepEqual(ids({ text: 'munoz' }), [4])
  assert.deepEqual(ids({ text: 'headaches' }), [1])
  assert.deepEqual(ids({ text: 'acuvue' }), [3])
  assert.deepEqual(ids({ text: 'lens shop' }), [2])
})

test('every word has to match, in any order', () => {
  assert.deepEqual(ids({ text: '  Muñoz  VISTA ' }), [4])
  assert.deepEqual(ids({ text: 'vista city' }), [])
})

test('the date range includes both ends', () => {
  assert.deepEqual(ids({ from: '2023-03-10', to: '2024-03-10' }), [3, 2])
  assert.deepEqual(ids({ from: '2024-03-11' }), [4])
  assert.deepEqual(ids({ to: '2022-03-09' }), [])
})

test('type matches a prescription or a purchase', () => {
  assert.deepEqual(ids({ type: 'contacts' }), [3, 2])
  assert.deepEqual(ids({ type: 'glasses' }), [4])
})

test('filters work together', () => assert.deepEqual(ids({ text: 'vista', type: 'contacts', to: '2024-12-31' }), [3]))

test('isFiltering ignores blanks', () => {
  assert.equal(isFiltering(NO_FILTERS), false)
  assert.equal(isFiltering({ ...NO_FILTERS, text: '  ' }), false)
  assert.equal(isFiltering({ ...NO_FILTERS, type: 'glasses' }), true)
})

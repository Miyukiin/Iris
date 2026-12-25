import test from 'node:test'
import assert from 'node:assert/strict'
import { addYears, examStatus, power, rxText, tidyPower } from './format.js'

test('power always shows the sign and two decimals', () => {
  assert.equal(power(-2.5), '−2.50')
  assert.equal(power(1), '+1.00')
  assert.equal(power(0), '0.00')
  assert.equal(power(null), '–')
})

test('rxText uses the usual shorthand', () => {
  assert.equal(rxText({ sphere: -2.25, cylinder: -0.5, axis: 0 }), '−2.25 / −0.50 × 0')
  assert.equal(rxText({ sphere: -1, cylinder: null }), '−1.00')
  assert.equal(rxText(undefined), '–')
})

test('tidyPower cleans up typing but never hides a mistake', () => {
  assert.equal(tidyPower('−2.5'), '-2.50')
  assert.equal(tidyPower('+1'), '+1.00')
  assert.equal(tidyPower('1,25'), '1.25')
  assert.equal(tidyPower('PL'), '0.00')
  assert.equal(tidyPower('abc'), 'abc')
  assert.equal(tidyPower(''), '')
})

test('examStatus', () => {
  assert.equal(examStatus(null), null)
  assert.equal(examStatus('2026-01-10', '2026-01-09').text.includes('in 1 day,'), true)
  assert.equal(examStatus('2026-01-01', '2026-01-09').urgent, true)
  assert.equal(examStatus('2027-01-01', '2026-01-09').urgent, false)
})

test('addYears', () => assert.equal(addYears('2025-03-10', 1), '2026-03-10'))

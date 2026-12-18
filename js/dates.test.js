// SPDX-FileCopyrightText: 2026 APS Conecta
// SPDX-License-Identifier: AGPL-3.0-or-later
import assert from 'node:assert/strict'
import test from 'node:test'
import { monthName, MONTHS } from './dates.js'

// Expected names written from the outside, not read back from the module under test.
const CALENDAR = [
	'enero',
	'febrero',
	'marzo',
	'abril',
	'mayo',
	'junio',
	'julio',
	'agosto',
	'septiembre',
	'octubre',
	'noviembre',
	'diciembre',
]

test('MONTHS is the Spanish calendar', () => {
	assert.deepEqual(MONTHS, CALENDAR)
})

test('a month reads as its name and its year', () => {
	for (const [index, name] of CALENDAR.entries()) {
		const month = String(index + 1).padStart(2, '0')
		assert.equal(monthName(`2026-${month}`), `${name} de 2026`)
	}
	assert.equal(monthName('1999-12'), 'diciembre de 1999')
})

test('anything that is not a month is empty', () => {
	assert.equal(monthName('2026-13'), '')
	assert.equal(monthName('2026-7'), '')
	assert.equal(monthName(''), '')
	assert.equal(monthName(null), '')
})

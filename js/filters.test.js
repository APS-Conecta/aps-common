import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { compareText, fold, textMatches } from './filters.js'

const corpus = JSON.parse(readFileSync(new URL('./fold-corpus.json', import.meta.url)))

test('fold matches the corpus', () => {
	for (const { input, folded } of corpus) {
		assert.equal(fold(input), folded)
	}
})

test('empty query matches everything', () => {
	assert.equal(textMatches('', ['anything']), true)
	assert.equal(textMatches('   ', ['anything']), true)
})

test('compareText orders text as a Spanish reader reads it', () => {
	assert.ok(compareText('Norte', 'Ñuñoa') < 0)
	assert.ok(compareText('Sector 2', 'Sector 10') < 0)
	assert.equal(compareText('árbol', 'arbol'), 0)
	assert.equal(compareText('Ñuñoa', 'ñuñoa'), 0)
	assert.ok(compareText('nunoa', 'Ñuñoa') < 0)
})

test('compareText sorts a list directly', () => {
	const unsorted = ['Sector 10', 'Ñuñoa', 'Norte', 'Sector 2']
	assert.deepEqual(unsorted.sort(compareText), ['Norte', 'Ñuñoa', 'Sector 2', 'Sector 10'])
})

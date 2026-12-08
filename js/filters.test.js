import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { fold, textMatches } from './filters.js'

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

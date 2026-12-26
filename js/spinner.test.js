// SPDX-FileCopyrightText: 2026 APS Conecta
// SPDX-License-Identifier: AGPL-3.0-or-later
import { JSDOM } from 'jsdom'
import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import test from 'node:test'

// What a browser and an app's bundler give the component: a DOM, and stylesheets that import as nothing.
const { window } = new JSDOM('', { url: 'http://localhost/' })
for (const key of Object.getOwnPropertyNames(window)) {
	if (!(key in globalThis)) {
		globalThis[key] = window[key]
	}
}
registerHooks({
	load: (url, context, next) => url.endsWith('.css')
		? { format: 'module', source: '', shortCircuit: true }
		: next(url, context),
})
const { mount } = await import('@vue/test-utils')
const { default: NcButton } = await import('@nextcloud/vue/components/NcButton')
const { default: NcLoadingIcon } = await import('@nextcloud/vue/components/NcLoadingIcon')
const { h } = await import('vue')
const { Spinner } = await import('./spinner.js')

/**
 * The drawn size, the accessible name and the text a person sees (an SVG's <title> is not on screen).
 *
 * @param wrapper
 */
function drawn(wrapper) {
	const icon = wrapper.getComponent(NcLoadingIcon)
	const svg = icon.get('svg')
	const visible = icon.element.cloneNode(true)
	visible.querySelectorAll('title').forEach((title) => title.remove())
	return {
		size: [svg.attributes('width'), svg.attributes('height')],
		role: icon.attributes('role'),
		label: icon.attributes('aria-label'),
		text: visible.textContent,
	}
}

test('a wait in a view has a ring of 32 px, with no text, named «Cargando…»', () => {
	assert.deepEqual(drawn(mount(Spinner)), { size: ['38', '38'], role: 'img', label: 'Cargando…', text: '' })
})

test('a wait takes the name the view gives it', () => {
	const wrapper = mount(Spinner, { props: { label: 'Cargando las calles…' } })
	assert.deepEqual(drawn(wrapper), { size: ['38', '38'], role: 'img', label: 'Cargando las calles…', text: '' })
})

test('in a button it is the 20 px icon beside the plain label', () => {
	const wrapper = mount(NcButton, {
		props: { disabled: true },
		slots: { icon: () => h(Spinner, { inButton: true }), default: () => 'Guardar' },
	})
	assert.deepEqual(drawn(wrapper), { size: ['20', '20'], role: 'img', label: 'Cargando…', text: '' })
	assert.equal(wrapper.get('.button-vue__text').text(), 'Guardar')
	assert.ok(wrapper.get('button').element.disabled)
})

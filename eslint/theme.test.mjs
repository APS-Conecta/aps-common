import test from 'node:test'
import assert from 'node:assert/strict'
import { copyFileSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { ESLint } from 'eslint'
import vueParser from 'vue-eslint-parser'
import theme from './theme.mjs'

// The theme rule as an app's lint runs it: the module's config on a file under src/, a .vue file read by the parser
// eslint-plugin-vue's flat presets give it. Every message is kept, so a source that fails to parse cannot pass.
const eslint = new ESLint({
	cwd: import.meta.dirname,
	overrideConfigFile: true,
	overrideConfig: [{ files: ['**/*.vue'], languageOptions: { parser: vueParser } }, theme],
})
const WRITES = ' writes a colour or a font: read a Nextcloud CSS variable, the suite\'s theme gives the brand'

async function written(source, filePath = 'src/components/Planted.vue') {
	const [result] = await eslint.lintText(source, { filePath })
	return result.messages.map((message) => `${message.line}: ${message.message}`)
}

// What each message found, without the sentence every one of them ends with.
async function found(source, filePath) {
	return (await written(source, filePath)).map((message) => message.replace(WRITES, ''))
}

test('fails on a colour planted in a component', async () => {
	assert.deepEqual(await written('<template>\n\t<p class="a">Hola</p>\n</template>\n\n<style scoped>\n.a {\n\tcolor: #123456;\n}\n</style>\n'),
		[`7: «#123456»${WRITES}`])
})

test('fails on rgb(), hsl() and a font family in a template or a style block, and on a font family in a script', async () => {
	assert.deepEqual(await found('<template>\n\t<svg><rect fill="rgba(0, 0, 0, .5)" /></svg>\n</template>\n\n'
		+ '<style scoped>\nsvg {\n\tfont-family: Fraunces, serif;\n\tcolor: hsl(10 20% 30%);\n}\n</style>\n'),
	['2: «rgba(»', '7: «font-family»', '8: «hsl(»'])
	assert.deepEqual(await written('export const label = { fontFamily: \'Nunito Sans\' }\n', 'src/charts.js'), [`1: «fontFamily»${WRITES}`])
})

test('fails on a colour named in CSS and on a font shorthand, never on a selector or a word in the text', async () => {
	assert.deepEqual(await found('<template>\n\t<p class="red" style="color: Navy">La red de salud</p>\n</template>\n\n'
		+ '<style scoped>\n.red:hover {\n\twhite-space: nowrap;\n\tborder: 1px solid white;\n\tfont: 600 1rem Fraunces;\n'
		+ '\tcolor: var(--color-main-text);\n}\n</style>\n'), ['2: «Navy»', '8: «white»', '9: «font: 600 1rem Fraunces»'])
})

test('fails on a colour named in a style binding, in either spelling', async () => {
	assert.deepEqual(await found('<template>\n\t<p :style="{ color: \'red\', background: \'white\' }">Hola</p>\n'
		+ '\t<p v-bind:style="{ \'border-color\': \'navy\' }">Chao</p>\n</template>\n'), ['2: «red»', '2: «white»', '3: «navy»'])
})

test('fails on a colour named in a single-quoted style attribute', async () => {
	assert.deepEqual(await found('<template>\n\t<p style=\'background: white; color: navy\'>Hola</p>\n</template>\n'), ['2: «white»', '2: «navy»'])
})

test('fails on a colour named in an SVG paint attribute, never on currentColor or none', async () => {
	assert.deepEqual(await found('<template>\n\t<svg><rect fill="red" stroke="white" /><path fill="none" stroke="currentColor" />\n'
		+ '\t\t<stop stop-color="Gold" /><feFlood flood-color="black" /><text :fill="\'navy\'">1</text></svg>\n</template>\n'),
	['2: «red»', '2: «white»', '3: «Gold»', '3: «black»', '3: «navy»'])
})

test('takes SVG geometry and the theme\'s variables for what they are', async () => {
	assert.deepEqual(await written('<template>\n\t<svg class="a" viewBox="0 0 24 24"><path d="M19 3H5C3.9 3 3 3.9 3 5V19L12,2A10,10 0 0,0 2,12Z"'
		+ ' fill="currentColor" stroke-dasharray="4 2" /></svg>\n</template>\n\n'
		+ '<style scoped>\n.a path {\n\tfill: none;\n\tstroke: var(--color-primary-element);\n\tborder: 1px solid transparent;\n}\n</style>\n'), [])
})

test('reads no comment, in a script, a template or a style block', async () => {
	assert.deepEqual(await written('<template>\n\t<!-- was #fff (#85) -->\n\t<p class="a">Hola</p>\n</template>\n\n'
		+ '<script>\n// territorio #104\n/* rgb(0 0 0), font-family: serif */\nexport default {}\n</script>\n\n'
		+ '<style scoped>\n/* was background: white; (#123) */\n.a {\n\tfont: inherit; /* not hsl(0 0% 0%) */\n}\n</style>\n'), [])
})

test('passes a var() fallback, and fails on a colour written beside one', async () => {
	assert.deepEqual(await found('<template>\n\t<p class="a" style="color: var(--color-main-text, #222)">Hola</p>\n'
		+ '\t<p style="color: var(--color-main-text, #fff">Chao :)</p>\n</template>\n\n'
		+ '<style scoped>\n.a {\n\tbackground: var(--color-main-background, white);\n\tborder: 1px solid var(--color-border, rgb(218 220 224));\n'
		+ '\toutline: var(--focus-width, 2px) solid #0b6bcb;\n\tcolor: var(--color-primary-element-text, var(--color-primary-element, rgb(0 0 0)));\n'
		+ '\tbox-shadow: 0 0 0 1px var(--color-border, #dadce0;\n}\n</style>\n'), ['3: «#fff»', '10: «#0b6bcb»', '12: «#dadce0»'])
})

test('passes a colour kept as data in a script, and fails on the same colour written in a style', async () => {
	assert.deepEqual(await written('export const INK = \'#13202b\'\nexport const PLATE = \'rgba(255, 255, 255, .78)\'\n'
		+ 'export const FARMACIA = { name: \'Farmacia\', prefix: \'FAR\', color: \'#1b6ec2\', legend: \'green\' }\n', 'src/lib/color.js'), [])
	assert.deepEqual(await found('<template>\n\t<p class="a" :style="{ background: colour }">Hola</p>\n</template>\n\n'
		+ '<script>\nconst WHITE = \'#ffffff\'\nconst shade = \'hsl(10 20% 30%)\'\nexport default { data: () => ({ colour: \'#0b6e4f\', WHITE, shade }) }\n</script>\n\n'
		+ '<style scoped>\n.a {\n\tcolor: #ffffff;\n\tborder-color: hsl(10 20% 30%);\n}\n</style>\n'), ['13: «#ffffff»', '14: «hsl(»'])
})

test('reads a hex of 3 to 8 digits as a colour', async () => {
	assert.deepEqual(await found('<style>\n.a { color: #12; }\n.b { color: #123; }\n.c { color: #12345678; }\n.d { color: #123456789; }\n</style>\n'),
		['3: «#123»', '4: «#12345678»'])
})

test('reads its edge forms: empty input, one-line blocks, shorthand properties and a block opener in a comment', async () => {
	assert.deepEqual(await written(''), [])
	assert.deepEqual(await written('', 'src/empty.js'), [])
	assert.deepEqual(await found('<template><p class="a" style="color:red">Hola</p></template><script>export const INK = \'#13202b\'</script>'
		+ '<style>.a{background:#fff;border:1px solid navy}</style>'), ['1: «red»', '1: «#fff»', '1: «navy»'])
	assert.deepEqual(await found('<style>\n.a {\n\tborder: 1px solid #ccc;\n\tbackground: url(a.png) no-repeat navy;\n'
		+ '\tbox-shadow: 0 0 0 1px rgba(0, 0, 0, .1);\n}\n</style>\n'), ['3: «#ccc»', '4: «navy»', '5: «rgba(»'])
	assert.deepEqual(await found('<template>\n\t<!-- <script> -->\n\t<p style="color: #fff">Hola</p>\n</template>\n\n'
		+ '<script>\n// <style>.a { color: #000 }</style>\nexport default {}\n</script>\n'), ['3: «#fff»'])
})

test('an app reads it from the aps-common clone beside it, with the README\'s import line and no package of its own', async () => {
	const [line] = readFileSync(new URL('../README.md', import.meta.url), 'utf8').match(/^import theme from '\.\.\/aps-common\/eslint\/theme\.mjs'$/m) ?? []
	assert.ok(line, 'the README shows the import line')
	const root = mkdtempSync(join(tmpdir(), 'aps-common-theme-'))
	try {
		mkdirSync(join(root, 'aps-common', 'eslint'), { recursive: true })
		copyFileSync(new URL('./theme.mjs', import.meta.url), join(root, 'aps-common', 'eslint', 'theme.mjs'))
		mkdirSync(join(root, 'app'))
		writeFileSync(join(root, 'app', 'eslint.config.mjs'), `${line}\n\nexport default [theme]\n`)
		const app = new ESLint({ cwd: join(root, 'app') })
		const [result] = await app.lintText('export const label = { fontFamily: \'Nunito Sans\' }\n', { filePath: join(root, 'app', 'src', 'charts.js') })
		assert.deepEqual(result.messages.map((message) => `${message.line}: ${message.ruleId}: ${message.message}`),
			[`1: aps-common/theme-only: «fontFamily»${WRITES}`])
	} finally {
		rmSync(root, { recursive: true, force: true })
	}
})

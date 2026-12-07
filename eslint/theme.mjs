// The theme is the only source of colour and font (Estadística #83): src/ reads Nextcloud's CSS variables, and the suite's
// theme gives the brand, light or dark. A comment is not read: blanked, it keeps every other line and column.
// A font family is read everywhere, a script's included.
const FONT_FAMILY = /\bfont-?family\b/gi
// A colour in a script is data (an <input type="color">'s value, a record's colour, a contrast's input): a hex or an
// rgb() or hsl() call is read in a .vue file's template and style blocks, never in a script.
const COLOUR = /#[\da-f]{3,8}\b|\b(?:rgb|hsl)a?\(/gi
const SCRIPT_BLOCK = /(<script\b[^>]*>)([\s\S]*?)(?=<\/script>)/g
// A var() fallback paints only where the theme lacks the variable, so the theme still gives the colour: it is not read.
// One level of nested call, a var() inside a fallback being read as its own, never past a declaration's or an
// attribute's end: a call it cannot close keeps its fallback read.
const FALLBACK = /(\bvar\(\s*--[\w-]+\s*,)((?:[^();{}<>"']|\([^();{}<>"']*\))*)(?=\))/gi
// CSS's 148 named colours. A name means a colour only where CSS or SVG paint is written: a style block's or a style
// attribute's declarations, where the font shorthand, which names a family, is read too, and an SVG paint attribute.
const NAMES = `aliceblue antiquewhite aqua aquamarine azure beige bisque black blanchedalmond blue blueviolet brown burlywood
cadetblue chartreuse chocolate coral cornflowerblue cornsilk crimson cyan darkblue darkcyan darkgoldenrod darkgray
darkgreen darkgrey darkkhaki darkmagenta darkolivegreen darkorange darkorchid darkred darksalmon darkseagreen
darkslateblue darkslategray darkslategrey darkturquoise darkviolet deeppink deepskyblue dimgray dimgrey dodgerblue
firebrick floralwhite forestgreen fuchsia gainsboro ghostwhite gold goldenrod gray green greenyellow grey honeydew
hotpink indianred indigo ivory khaki lavender lavenderblush lawngreen lemonchiffon lightblue lightcoral lightcyan
lightgoldenrodyellow lightgray lightgreen lightgrey lightpink lightsalmon lightseagreen lightskyblue lightslategray
lightslategrey lightsteelblue lightyellow lime limegreen linen magenta maroon mediumaquamarine mediumblue
mediumorchid mediumpurple mediumseagreen mediumslateblue mediumspringgreen mediumturquoise mediumvioletred
midnightblue mintcream mistyrose moccasin navajowhite navy oldlace olive olivedrab orange orangered orchid
palegoldenrod palegreen paleturquoise palevioletred papayawhip peachpuff peru pink plum powderblue purple
rebeccapurple red rosybrown royalblue saddlebrown salmon sandybrown seagreen seashell sienna silver skyblue
slateblue slategray slategrey snow springgreen steelblue tan teal thistle tomato turquoise violet wheat white
whitesmoke yellow yellowgreen`
const NAMED = new RegExp(`(?<![\\w-])(?:${NAMES.split(/\s+/).join('|')})(?![\\w-])`, 'gi')
const STYLE_BLOCK = /<style\b[^>]*>([\s\S]*?)<\/style>/dg
// An attribute, bound or not, in either quote, its value ending at its own closing quote: style's declarations, or paint.
const ATTRIBUTE = /\s(?:v-bind:|:)?(style|fill|stroke|stop-color|flood-color|lighting-color|color)=(["'])([\s\S]*?)\2/dg
const DECLARATION = /([\w-]+)['"]?\s*:([^;{}]*)(?=[;}]|$)/dg
const KEYWORD = /^\s*(?:inherit|initial|unset|revert(?:-layer)?)\s*$/i
const blank = (text) => text.replace(/\S/g, ' ')

// The file as it ships: its script and template comments, which the parser knows, and its style blocks' own.
function uncommented(sourceCode) {
	let text = sourceCode.text
	for (const { range: [start, end] } of [...sourceCode.getAllComments(), ...(sourceCode.ast.templateBody?.comments ?? [])]) {
		text = text.slice(0, start) + blank(text.slice(start, end)) + text.slice(end)
	}
	return text.replace(/(<style\b[^>]*>)([\s\S]*?)(?=<\/style>)/g, (_, open, css) => open + css.replace(/\/\*[\s\S]*?\*\//g, blank))
}

const themeOnly = {
	meta: {
		type: 'problem',
		messages: { written: '«{{found}}» writes a colour or a font: read a Nextcloud CSS variable, the suite\'s theme gives the brand' },
	},
	create(context) {
		const { sourceCode } = context
		return {
			'Program:exit'() {
				const report = (index, found) => context.report({ loc: sourceCode.getLocFromIndex(index), messageId: 'written', data: { found } })
				const text = uncommented(sourceCode).replace(FALLBACK, (_, call, fallback) => call + blank(fallback))
				for (const match of text.matchAll(FONT_FAMILY)) {
					report(match.index, match[0])
				}
				const unscripted = context.filename.endsWith('.vue') ? text.replace(SCRIPT_BLOCK, (_, open, script) => open + blank(script)) : ''
				for (const match of unscripted.matchAll(COLOUR)) {
					report(match.index, match[0])
				}
				const named = (value, at) => {
					for (const name of value.matchAll(NAMED)) {
						report(at + name.index, name[0])
					}
				}
				const css = [...text.matchAll(STYLE_BLOCK)].map((block) => [block[1], block.indices[1][0]])
				for (const { 1: attribute, 3: value, indices } of text.matchAll(ATTRIBUTE)) {
					if (attribute === 'style') {
						css.push([value, indices[3][0]])
					} else {
						named(value, indices[3][0])
					}
				}
				for (const [declarations, start] of css) {
					for (const { 1: property, 2: value, indices } of declarations.matchAll(DECLARATION)) {
						const at = start + indices[2][0]
						if (property.toLowerCase() === 'font' && !KEYWORD.test(value)) {
							report(at, `font: ${value.trim()}`)
						}
						named(value, at)
					}
				}
			},
		}
	},
}

// What an app's lint adds, read from the aps-common clone beside it (ADR-0002): the rule, on the app's own sources.
export default {
	files: ['src/**/*.{js,vue}'],
	plugins: { 'aps-common': { rules: { 'theme-only': themeOnly } } },
	rules: { 'aps-common/theme-only': 'error' },
}

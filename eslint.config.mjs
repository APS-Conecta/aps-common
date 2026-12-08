import { recommendedJavascript } from '@nextcloud/eslint-config'

// Nextcloud's ESLint config as shipped (rule 13 of «Estándares de código»): its code style for plain JavaScript.
export default [
	...recommendedJavascript,
	// The preset ignores js/, an app's build output; here js/ is the package's source.
	{ ignores: ['!js/'] },
	{
		files: ['js/api.js'],
		rules: {
			// loggers is the console half of the error shape, through console.warn and console.error: the preset's
			// @nextcloud/logger would be a runtime dependency (rule 14 of «Estándares de código»). Any other console method
			// fails.
			'no-console': ['error', { allow: ['warn', 'error'] }],
		},
	},
]

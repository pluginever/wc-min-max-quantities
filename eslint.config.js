/**
 * External dependencies
 */
const defaultConfig = require( '@byteever/scripts/config/eslint.config' );
const playwright = require( 'eslint-plugin-playwright' );

const E2E_SPECS = 'tests/e2e/specs/*/**/*.js';

module.exports = [
	...defaultConfig,
	{
		ignores: [
			// PHPUnit's HTML coverage report ships minified third-party scripts.
			'tests/coverage/**',
			'tests/e2e/artifacts/**',
			'vendor/**',
			'assets/build/**',
		],
	},
	{
		rules: {
			'@wordpress/i18n-text-domain': [
				'error',
				{ allowedTextDomain: 'wc-min-max-quantities' },
			],
		},
	},
	{
		...playwright.configs[ 'flat/recommended' ],
		files: [ E2E_SPECS, 'tests/e2e/support/**/*.js' ],
		settings: {
			playwright: { globalAliases: { test: [ 'setup', 'teardown' ] } },
		},
		rules: {
			...playwright.configs[ 'flat/recommended' ].rules,
			'playwright/expect-expect': [
				'warn',
				{ assertFunctionNames: [ 'fixme' ] },
			],
			'playwright/no-skipped-test': [
				'warn',
				{ allowConditional: true },
			],
			'react-hooks/rules-of-hooks': 'off',
		},
	},
	{
		files: [
			'tests/e2e/support/setup.js',
			'tests/e2e/support/teardown.js',
		],
		rules: { 'playwright/expect-expect': 'off' },
	},
	{
		files: [ E2E_SPECS ],
		rules: {
			'no-restricted-syntax': [
				'error',
				{
					selector:
						'CallExpression[callee.property.name=/^(locator|frameLocator|getBy[A-Z]\\w*|\\$|\\$\\$)$/]',
					message:
						'Specs hold no locators. Put this in a page object under support/pages.',
				},
				{
					selector:
						'CallExpression:matches([callee.object.name=/page$/i], [callee.object.property.name=/page$/i])[callee.property.name=/^(\\$eval|\\$\\$eval|check|click|dblclick|dispatchEvent|dragAndDrop|fill|focus|getAttribute|hover|innerHTML|innerText|inputValue|isChecked|isDisabled|isEditable|isEnabled|isHidden|isVisible|press|selectOption|setChecked|setInputFiles|tap|textContent|type|uncheck|waitForSelector)$/]',
					message:
						'Specs hold no selectors. Put this in a page object under support/pages.',
				},
				{
					selector:
						'CallExpression[callee.name="require"][arguments.0.value!=/\\/support\\//]',
					message: 'Specs import only from support/.',
				},
				{
					selector:
						'ImportDeclaration[source.value!=/\\/support\\//]',
					message: 'Specs import only from support/.',
				},
			],
		},
	},
];

/**
 * External dependencies
 */
const config = require( '@byteever/scripts/config/prettier.config' );

module.exports = {
	...config,
	overrides: [
		...config.overrides,
		// Match .editorconfig, which indents these with spaces.
		{
			files: [ '*.md', '*.yml', '*.yaml' ],
			options: { tabWidth: 2, useTabs: false },
		},
	],
};

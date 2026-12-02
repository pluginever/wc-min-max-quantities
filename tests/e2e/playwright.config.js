/**
 * External dependencies
 */
const path = require( 'node:path' );
const { devices } = require( '@playwright/test' );

// The site .wp-env.test.json starts; another site is named by WP_BASE_URL.
process.env.WP_BASE_URL ??= 'http://localhost:8951';
// Every output of the run stays in the suite's folder, never in the plugin's root; the runner presets artifacts/.
process.env.WP_ARTIFACTS_PATH = path.join( __dirname, 'artifacts' );

/**
 * WordPress dependencies
 */
const config = require( '@wordpress/scripts/config/playwright.config' );

/**
 * Internal dependencies
 */
const { buildProjects } = require( './areas' );

module.exports = {
	...config,
	testDir: './specs',
	// The stock command starts the development site; the tests run on .wp-env.test.json.
	webServer: {
		...config.webServer,
		command: 'npm run wp-env:test start',
		timeout: 600_000,
	},
	reporter: [
		[ 'list' ],
		[
			'html',
			{
				open: 'never',
				outputFolder: path.join(
					process.env.WP_ARTIFACTS_PATH,
					'report'
				),
			},
		],
	],
	use: {
		...config.use,
		...devices[ 'Desktop Chrome' ],
		video: 'retain-on-failure',
		screenshot: { mode: 'only-on-failure', fullPage: true },
	},
	projects: buildProjects(),
};

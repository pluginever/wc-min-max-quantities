/**
 * Internal dependencies
 */
const { test: teardown } = require( './test' );

teardown(
	'Pro, the theme and the cart and checkout pages go back as the run found them',
	async ( { api } ) => {
		await api.restoreSite();
	}
);

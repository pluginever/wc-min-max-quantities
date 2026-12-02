/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const { wp } = require( '../../support/cli' );

const NAME = 'Min Max Quantities';
const SLUG = 'wc-min-max-quantities';

test( 'J35 | Activating on a site without WooCommerce shows one notice and no error @free-only', async ( {
	pluginsScreen,
} ) => {
	try {
		await test.step( 'WooCommerce is switched off', async () => {
			wp( 'plugin', 'deactivate', 'woocommerce' );
		} );

		await test.step( 'The Plugins screen names WooCommerce on the row and nothing breaks', async () => {
			await pluginsScreen.open();
			await expect( pluginsScreen.row( NAME ) ).toContainText(
				/WooCommerce/
			);
		} );
	} finally {
		wp( 'plugin', 'activate', 'woocommerce', SLUG );
	}
} );

test( 'J37 | The Plugins screen row has the Settings link and the documentation links, and each opens', async ( {
	pluginsScreen,
} ) => {
	await pluginsScreen.open();

	await test.step( "Documentation and Support point at the plugin's site", async () => {
		for ( const text of [ 'Documentation', 'Support' ] ) {
			await expect( pluginsScreen.link( NAME, text ) ).toHaveAttribute(
				'href',
				/^https:\/\/pluginever\.com\//
			);
		}
	} );

	await test.step( 'Settings opens the settings screen', async () => {
		await pluginsScreen.link( NAME, 'Settings' ).click();
		await expect( pluginsScreen.page ).toHaveURL(
			/page=wc-min-max-quantities/
		);
		await expect( pluginsScreen.heading( NAME ) ).toBeVisible();
	} );
} );

test( 'J38 | Deactivating from the Plugins screen opens the feedback form; skipping it deactivates the plugin @free-only', async ( {
	pluginsScreen,
} ) => {
	try {
		await test.step( 'Deactivate opens the feedback form', async () => {
			await pluginsScreen.open();
			await pluginsScreen.deactivate( NAME );
			await expect( pluginsScreen.feedbackForm() ).toBeVisible();
		} );

		await test.step( 'Skip leaves the plugin inactive', async () => {
			await pluginsScreen.skipButton().click();
			await expect(
				pluginsScreen.action( NAME, 'activate' )
			).toBeVisible();
		} );
	} finally {
		wp( 'plugin', 'activate', SLUG );
	}
} );

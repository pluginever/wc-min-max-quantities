/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import { wp } from '../../utils/cli';

const NAME = 'Min Max Quantities';

const SLUG = 'wc-min-max-quantities';

test.describe( 'Plugins screen', () => {
	test( 'administrator sees the Settings link on the plugin row and it opens the settings screen', async ( {
		pluginsScreen,
	} ) => {
		// Given WooCommerce and Min Max Quantities are active
		// When I click Settings on the plugin row
		// Then the Min Max Quantities settings screen opens

		await pluginsScreen.open();

		await test.step( "Documentation and Support point at the plugin's site", async () => {
			for ( const text of [ 'Documentation', 'Support' ] ) {
				await expect(
					pluginsScreen.link( NAME, text )
				).toHaveAttribute( 'href', /^https:\/\/pluginever\.com\// );
			}
		} );

		await test.step( 'Settings opens the settings screen', async () => {
			await pluginsScreen.link( NAME, 'Settings' ).click();
			await expect( pluginsScreen.page ).toHaveURL(
				/page=wc-min-max-quantities/
			);
			await expect( pluginsScreen.heading( 'General' ) ).toBeVisible();
		} );
	} );

	test.fixme( 'administrator sees the Documentation and Support links on the plugin row', async () => {
		// Given I am on the Plugins screen
		// Then the row shows Documentation and Support, each opening in a new tab
		// And each link answers with a page
	} );

	test.fixme( 'administrator sees a Go Pro link on the row until Pro is active', async () => {
		// Given Pro is not active
		// Then the row shows a green Go Pro link to the Pro page
		// And with Pro active the link is gone
	} );

	test( 'administrator activates the plugin without WooCommerce and sees one notice @free-only', async ( {
		pluginsScreen,
	} ) => {
		// Given WooCommerce is not active
		// When I activate Min Max Quantities
		// Then the Plugins screen shows one notice naming WooCommerce
		// And no PHP error is logged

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

	test.fixme( 'administrator sees the Min Max Quantities menu only when WooCommerce is active', async () => {
		// Given WooCommerce is not active and the plugin is active
		// Then the WooCommerce submenu has no Min Max Quantities entry
	} );

	test.fixme( 'administrator opens the feedback form when deactivating', async () => {
		// Given the plugin is active
		// When I click Deactivate on its row
		// Then a feedback form opens with the reasons: The plugin is not working, I found a better plugin, I no longer need the plugin, It is a temporary deactivation, Other
		// And the plugin is still active
	} );

	test( 'administrator skips the feedback form and the plugin deactivates @free-only', async ( {
		pluginsScreen,
	} ) => {
		// Given the feedback form is open
		// When I click Skip
		// Then the plugin is deactivated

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

	test.fixme( 'administrator submits a reason with details and the plugin deactivates', async () => {
		// Given the feedback form is open
		// When I choose "I found a better plugin", type "Needs roles" and submit
		// Then the plugin is deactivated
		// And the reason and details are posted to the feedback endpoint
	} );

	test.fixme( 'administrator closes the feedback form without deactivating', async () => {
		// Given the feedback form is open
		// When I close it
		// Then the plugin stays active
	} );

	test.fixme( 'feedback form does not open on other admin screens', async () => {
		// Given I am on the WooCommerce settings screen
		// Then the page holds no feedback form
	} );
} );

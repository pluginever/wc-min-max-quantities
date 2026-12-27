/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';

const LIMITS = {
	wcmmq_min_qty: '2',
	wcmmq_max_qty: '10',
	wcmmq_step: '2',
	wcmmq_min_cart_qty: '4',
	wcmmq_max_cart_qty: '40',
};

test.describe( 'Min Max Quantities settings', () => {
	test.fixme( 'administrator opens the settings screen from the WooCommerce menu', async () => {
		// Given WooCommerce is active
		// When I open WooCommerce > Min Max Quantities
		// Then the settings screen opens at the General tab
		// And the sidebar reaches the bottom of the screen, with no WordPress footer under it
	} );

	test.fixme( 'administrator sees only the General tab and the Documentation link in the tab bar', async () => {
		// Given Pro is not active
		// When I open the settings screen
		// Then the tab bar shows the General tab, active, and a Documentation link that opens in a new tab
		// And every tab in the bar opens without an error
	} );

	test.fixme( 'administrator sees the Product Limits and Cart Limits sections on the General tab', async () => {
		// Given I am on the General tab
		// Then the Product Limits section has Minimum quantity, Maximum quantity and Quantity step fields
		// And the Cart Limits section has Minimum quantity, Maximum quantity, Minimum total and Maximum total fields
		// And each field shows its description
	} );

	test( 'administrator opens every settings tab and saves a field that holds after a reload', async ( {
		settings,
	} ) => {
		// The PHP log and the console are read after every step, so a tab that errors fails here.
		for ( const tab of [ 'General', 'Messages', 'Advanced' ] ) {
			await test.step( `The ${ tab } tab opens`, async () => {
				await settings.open( tab );
				await expect( settings.title( tab ) ).toBeVisible();
			} );
		}

		await test.step( 'A field saved on General holds its value after a reload', async () => {
			await settings.open( 'General' );
			await settings.save( { wcmmq_step: '3' } );
			await expect( settings.saved() ).toBeVisible();
			await settings.page.reload();
			expect( await settings.value( 'wcmmq_step' ) ).toBe( '3' );
		} );
	} );

	test( 'administrator saves the global product limits', async ( {
		settings,
	} ) => {
		// Given the global product limits are empty
		// When I enter a minimum of 2, a maximum of 10 and a step of 2 and save
		// Then I see a success message
		// And after reloading, the three fields hold 2, 10 and 2

		await test.step( 'The store owner fills the global limits and saves', async () => {
			await settings.setGlobal( LIMITS );
			await expect( settings.saved() ).toBeVisible();
		} );

		await test.step( 'After opening the screen again, every value is there', async () => {
			await settings.open( 'General' );

			for ( const [ id, value ] of Object.entries( LIMITS ) ) {
				expect( await settings.value( id ) ).toBe( value );
			}
		} );
	} );

	test.fixme( 'administrator saves the global cart limits', async () => {
		// Given the global cart limits are empty
		// When I enter a cart minimum quantity of 3, a cart maximum quantity of 20, a minimum total of 25.50 and a maximum total of 500 and save
		// Then after reloading, the four fields hold 3, 20, 25.50 and 500
	} );

	test.fixme( 'administrator clears a global limit', async () => {
		// Given a global maximum quantity of 10 is saved
		// When I empty the Maximum quantity field and save
		// Then after reloading, the field is empty and no maximum applies
	} );

	test.fixme( 'administrator cannot enter a negative minimum total', async () => {
		// Given I am on the General tab
		// When I enter -5 in Minimum total
		// Then the field refuses the value because its lowest allowed value is 0
	} );

	test( 'administrator saves a minimum total with decimals and sees it unchanged', async ( {
		settings,
	} ) => {
		// Given the global limits are empty
		// When I enter a minimum total of 49.99 and save
		// Then after reloading, the field holds 49.99

		await settings.setGlobal( { wcmmq_min_cart_total: '49.99' } );
		await expect( settings.saved() ).toBeVisible();
		await settings.page.reload();
		expect( await settings.value( 'wcmmq_min_cart_total' ) ).toBe(
			'49.99'
		);
	} );

	test( 'administrator of a store that sells decimals saves a step of 0.25', async ( {
		api,
		settings,
	} ) => {
		// Given WooCommerce sells decimal quantities
		// When I enter a minimum of 0.5 and a step of 0.25 and save
		// Then after reloading, the fields hold 0.5 and 0.25

		api.setOptions( { wcmmq_e2e_decimals: 1 } );
		await settings.setGlobal( {
			wcmmq_min_qty: '0.5',
			wcmmq_step: '0.25',
		} );
		await expect( settings.saved() ).toBeVisible();
		await settings.page.reload();
		expect( await settings.value( 'wcmmq_min_qty' ) ).toBe( '0.5' );
		expect( await settings.value( 'wcmmq_step' ) ).toBe( '0.25' );
	} );

	test( 'administrator who goes back from an unsaved field lands on the screen the address names', async ( {
		settings,
	} ) => {
		// Given I opened General from Messages and typed a minimum without saving
		// When I press Back
		// Then the Messages screen opens under its own address

		await settings.open( 'Messages' );
		await settings.tab( 'General' ).click();
		await settings.input( 'wcmmq_min_qty' ).fill( '7' );
		await settings.page.goBack();
		await expect( settings.title( 'Messages' ) ).toBeVisible();
		await expect( settings.page ).toHaveURL( /#\/settings\/messages$/ );
	} );

	test.fixme( 'administrator is told when a step does not divide the maximum', async () => {
		// Given I am on the General tab
		// When I enter a maximum quantity of 10 and a step of 3 and save
		// Then I see a message that the step will be ignored because 10 is not a multiple of 3
	} );

	test.fixme( 'administrator sees the premium card in the settings sidebar without false claims', async () => {
		// Given Pro is not active
		// When I open the settings screen
		// Then the sidebar shows a Premium Features card with a Get Premium button
		// And the card does not list restrictions for each product or for the order total, because both are free
		// And the card links to Join our Community, Request a Feature and Report a Bug
	} );

	test.fixme( 'administrator does not see the premium card when Pro is active', async () => {
		// Given Pro is active
		// When I open the settings screen
		// Then the sidebar has no Premium Features card
	} );

	test.fixme( 'administrator sees the Key Manager promo until Key Manager is active', async () => {
		// Given WC Key Manager is not active
		// When I open the settings screen
		// Then the sidebar shows a Key Manager card with an Install Now button
		// And once WC Key Manager is active, the card is gone
	} );

	test.fixme( 'administrator sees the support panel in the sidebar', async () => {
		// Given I am on the settings screen
		// Then the sidebar shows Need Help? with the community group link and the contact link
	} );

	test.fixme( 'shop manager without manage options cannot open the settings screen', async () => {
		// Given a user with the shop manager role but no manage_options capability
		// When they open the settings screen URL
		// Then WordPress refuses access and the settings are not shown
	} );
} );

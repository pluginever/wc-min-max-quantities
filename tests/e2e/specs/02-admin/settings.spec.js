/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );

const LIMITS = {
	wcmmq_min_qty: '2',
	wcmmq_max_qty: '10',
	wcmmq_step: '2',
	wcmmq_min_cart_qty: '4',
	wcmmq_max_cart_qty: '40',
};

test( 'J30 | Saving global limits on the settings screen persists them', async ( {
	settings,
} ) => {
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

test( 'J36 | Every settings tab opens, and one field on it saves and shows after a reload', async ( {
	settings,
} ) => {
	await settings.open( 'General' );

	const tabs = ( await settings.tabNames() ).map( ( name ) => name.trim() );

	// The PHP log and the console are read after every step, so a tab that errors fails here.
	for ( const tab of tabs ) {
		await test.step( `The ${ tab } tab opens`, async () => {
			await settings.open( tab );
			await expect( settings.tab( tab ) ).toHaveClass( /nav-tab-active/ );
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

/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const { addSimpleProduct } = require( '../../support/data/catalogue' );

test( 'J1 | Product page quantity input starts at the global minimum', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global minimum of 3', async () => {
		api.setOptions( { wcmmq_min_qty: 3 } );
	} );

	await test.step( 'The shopper opens the product page', async () => {
		await productPage.open( product );
	} );

	await test.step( 'The quantity starts at 3 and goes no lower', async () => {
		await expect( productPage.quantity() ).toHaveValue( '3' );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '3' );
	} );
} );

test( 'J4 | Adding fewer than the minimum is refused with a notice naming the minimum @smoke', async ( {
	api,
	productPage,
	cart,
}, testInfo ) => {
	test.fixme(
		testInfo.project.name.startsWith( 'pro' ),
		"T005, with Pro on: adding fewer than the minimum is accepted with no notice; Pro replaces free's add-to-cart check with one that has no minimum (Pro Cart.php:32-34, add_to_cart_validation)."
	);

	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global minimum of 3', async () => {
		api.setOptions( { wcmmq_min_qty: 3 } );
	} );

	await test.step( 'The browser holds back 1 on the quantity field', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '3' );
	} );

	await test.step( 'The store refuses 1 sent past the browser, naming 3', async () => {
		await productPage.submitPastBrowser( 1 );
		await expect( productPage.errors() ).toContainText(
			/minimum required quantity.*\b3\b/i
		);
	} );

	await test.step( 'The cart stays empty', async () => {
		await cart.open();
		await expect( cart.empty() ).toBeVisible();
	} );
} );

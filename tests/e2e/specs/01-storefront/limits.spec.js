/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const { addSimpleProduct, meta } = require( '../../support/data/catalogue' );

test( 'J2 | Quantity input will not go above the global maximum', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global maximum of 5', async () => {
		api.setOptions( { wcmmq_min_qty: 1, wcmmq_max_qty: 5 } );
	} );

	await test.step( 'The input stops at 5', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'max', '5' );
		await productPage.quantity().fill( '5' );
		await productPage.quantity().press( 'ArrowUp' );
		await expect( productPage.quantity() ).toHaveValue( '5' );
	} );
} );

test( 'J3 | Quantity input moves by the step', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global step of 2', async () => {
		api.setOptions( { wcmmq_min_qty: 0, wcmmq_step: 2 } );
	} );

	await test.step( 'One press of the up arrow moves the quantity by 2', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'step', '2' );
		await expect( productPage.quantity() ).toHaveValue( '2' );
		await productPage.quantity().press( 'ArrowUp' );
		await expect( productPage.quantity() ).toHaveValue( '4' );
	} );
} );

test( 'J5 | Adding more than the maximum is refused with a notice naming the maximum @smoke', async ( {
	api,
	productPage,
	cart,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global maximum of 5', async () => {
		api.setOptions( { wcmmq_min_qty: 1, wcmmq_max_qty: 5 } );
	} );

	await test.step( 'The store refuses 6 sent past the browser, naming 5', async () => {
		await productPage.open( product );
		await productPage.submitPastBrowser( 6 );
		await expect( productPage.errors() ).toContainText(
			/maximum allowed quantity.*\b5\b/i
		);
	} );

	await test.step( 'The cart holds nothing', async () => {
		await cart.open();
		await expect( cart.empty() ).toBeVisible();
	} );
} );

test( 'J6 | Adding a quantity that is not a multiple of the step is refused', async ( {
	api,
	productPage,
	cart,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global step of 2', async () => {
		api.setOptions( { wcmmq_min_qty: 0, wcmmq_step: 2 } );
	} );

	await test.step( 'The store refuses 3, naming the step', async () => {
		await productPage.open( product );
		await productPage.submitPastBrowser( 3 );
		await expect( productPage.errors() ).toContainText( /groups of 2/i );
	} );

	await test.step( 'The cart stays empty', async () => {
		await cart.open();
		await expect( cart.empty() ).toBeVisible();
	} );
} );

test( 'J7 | A product with its own limits uses them, not the global ones', async ( {
	api,
	productPage,
}, testInfo ) => {
	test.fixme(
		testInfo.project.name.startsWith( 'pro' ),
		"T005, with Pro on: adding fewer than the minimum is accepted with no notice; Pro replaces free's add-to-cart check with one that has no minimum (Pro Cart.php:32-34, add_to_cart_validation)."
	);

	const product = await addSimpleProduct( api, {
		meta_data: meta( { _wcmmq_enable: 'yes', _wcmmq_min_qty: 5 } ),
	} );

	await test.step( 'The store owner sets a global minimum of 3', async () => {
		api.setOptions( { wcmmq_min_qty: 3 } );
	} );

	await test.step( 'The page starts at 5', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveValue( '5' );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '5' );
	} );

	await test.step( 'The store refuses 4, naming 5', async () => {
		await productPage.submitPastBrowser( 4 );
		await expect( productPage.errors() ).toContainText(
			/minimum required quantity.*\b5\b/i
		);
	} );
} );

test( 'J8 | An excluded product can be bought in any quantity', async ( {
	api,
	productPage,
	cart,
} ) => {
	const product = await addSimpleProduct( api, {
		meta_data: meta( { _wcmmq_disable: 'yes' } ),
	} );

	await test.step( 'The store owner sets a global minimum of 3', async () => {
		api.setOptions( { wcmmq_min_qty: 3 } );
	} );

	await test.step( 'The shopper adds 1 with no notice', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveValue( '1' );
		await productPage.addToCart( 1 );
		await expect( productPage.errors() ).toHaveCount( 0 );
	} );

	await test.step( 'The cart holds 1', async () => {
		await cart.open();
		await expect( cart.lineQuantity( product.name ) ).toHaveValue( '1' );
	} );
} );

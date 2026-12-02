/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const { GUEST, addSimpleProduct } = require( '../../support/data/catalogue' );

test( 'J17 | A valid cart reaches the order-received page @smoke', async ( {
	api,
	productPage,
	cart,
	checkout,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner sets a global minimum of 2', async () => {
		api.setOptions( { wcmmq_min_qty: 2 } );
	} );

	await test.step( 'The shopper adds 2 to the cart', async () => {
		await productPage.open( product );
		await productPage.addToCart( 2 );
		await expect( productPage.errors() ).toHaveCount( 0 );
	} );

	await test.step( 'The cart holds 2 and goes to checkout', async () => {
		await cart.open();
		await expect( cart.lineQuantity( product.name ) ).toHaveValue( '2' );
		await cart.proceed();
	} );

	await test.step( 'The guest fills the address and places the order', async () => {
		await checkout.fillBilling( GUEST );
		await checkout.placeOrder();
		api.adopt( '/wc/v3/orders', checkout.orderId() );
	} );

	await test.step( 'The order-received page thanks the shopper', async () => {
		await expect( checkout.received() ).toBeVisible();
	} );
} );

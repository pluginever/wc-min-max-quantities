/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import {
	addSimpleProduct,
	orderCount,
	GUEST,
} from '../../utils/data/catalogue';

// Puts a quantity in the cart under no limit, then sets the limits the journey is about.
const fillCart = async ( { api, productPage }, product, quantity, limits ) => {
	await productPage.open( product );
	await productPage.addToCart( quantity );
	await expect( productPage.errors() ).toHaveCount( 0 );
	api.setOptions( limits );
};

// The store sends the shopper to the cart or shows the notice on checkout; either way the order is not placed.
const expectNotPlaced = async ( { api, checkout, cart }, notice, before ) => {
	await checkout.open();
	await expect( checkout.errors().or( cart.errors() ).first() ).toContainText(
		notice
	);
	await expect( checkout.page ).not.toHaveURL( /order-received/ );
	expect( await orderCount( api ) ).toBe( before );
};

const orderLimit = ( title, { quantity, limits, notice } ) =>
	test( title, async ( { api, productPage, cart, checkout } ) => {
		const product = await addSimpleProduct( api );
		const before = await orderCount( api );

		await test.step( 'The shopper fills the cart', async () => {
			await fillCart( { api, productPage }, product, quantity, {
				wcmmq_min_qty: 1,
				wcmmq_max_qty: 0,
				...limits,
			} );
		} );

		await test.step( 'The cart names the limit', async () => {
			await cart.open();
			await expect( cart.errors().first() ).toContainText( notice );
		} );

		await test.step( 'Checkout names the limit and no order is created', async () => {
			await expectNotPlaced( { api, checkout, cart }, notice, before );
		} );
	} );

test.describe( 'Checkout page', () => {
	test( 'guest completes an order that meets every limit @smoke', async ( {
		api,
		productPage,
		cart,
		checkout,
	} ) => {
		// Given a minimum of 2 and 2 of a product in the cart
		// When I check out as a guest
		// Then I reach the order-received page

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
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'2'
			);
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

	// Given a minimum order quantity of 4 and 2 items in the cart
	// When I open the checkout page and place the order
	// Then I see the minimum order quantity notice naming 4
	// And no order is created
	orderLimit(
		'customer cannot place an order below the minimum order quantity @smoke',
		{
			quantity: 2,
			limits: { wcmmq_min_cart_qty: 4 },
			notice: /minimum required quantity in the cart is 4/i,
		}
	);

	// Given a maximum order quantity of 4 and 5 items in the cart
	// When I open the checkout page and place the order
	// Then I see the maximum order quantity notice naming 4
	// And no order is created
	orderLimit(
		'customer cannot place an order above the maximum order quantity',
		{
			quantity: 5,
			limits: { wcmmq_max_cart_qty: 4 },
			notice: /maximum allowed order quantity is 4/i,
		}
	);

	// Given a minimum order total of 50 and 20 worth of products in the cart
	// When I open the checkout page and place the order
	// Then I see the minimum order total notice naming 50
	// And no order is created
	orderLimit(
		'customer cannot place an order below the minimum order amount',
		{
			quantity: 2,
			limits: { wcmmq_min_cart_total: 50 },
			notice: /minimum allowed order total value is .*50/i,
		}
	);

	// Given a maximum order total of 50 and 60 worth of products in the cart
	// When I open the checkout page and place the order
	// Then I see the maximum order total notice naming 50
	// And no order is created
	orderLimit(
		'customer cannot place an order above the maximum order amount (T004)',
		{
			quantity: 6,
			limits: { wcmmq_max_cart_total: 50 },
			notice: /maximum allowed order total value is .*50/i,
		}
	);

	test.fixme( 'customer cannot place an order with a line under its minimum', async () => {
		// Given a minimum of 3 and a line of 1
		// When I open the checkout page and place the order
		// Then I see "The minimum required quantity for the product is 3."
		// And no order is created
	} );

	test.fixme( 'customer cannot place an order with a line over its maximum', async () => {
		// Given a maximum of 5 and a line of 6
		// When I open the checkout page and place the order
		// Then I see "The maximum allowed quantity for the product is 5."
		// And no order is created
	} );

	test.fixme( 'customer cannot place an order with a line off the step', async () => {
		// Given a step of 2 and a line of 3
		// When I open the checkout page and place the order
		// Then I see "must be bought in groups of 2."
		// And no order is created
	} );

	test.fixme( 'customer can place an order with lines exactly at the minimum and the maximum', async () => {
		// Given a minimum of 3, a maximum of 5 and a line of 5
		// When I open the checkout page and place the order
		// Then I reach the order-received page
	} );

	test.fixme( 'customer counts an excluded product toward the order limits at checkout', async () => {
		// Given a minimum order quantity of 4, 2 of an excluded product and 2 of another product
		// When I open the checkout page and place the order
		// Then I see no notice and reach the order-received page
	} );

	test.fixme( 'customer cannot place an order from the block checkout with a line under its minimum', async () => {
		// Given a minimum of 3, a line of 1 and the block checkout
		// When I open the block checkout page
		// Then I see the minimum notice
		// And I cannot place the order
	} );
} );

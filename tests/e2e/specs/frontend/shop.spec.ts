/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import { addSimpleProduct } from '../../utils/data/catalogue';

test.describe( 'Shop page', () => {
	test( 'customer adds the minimum quantity from the shop page', async ( {
		api,
		shopPage,
		cart,
	} ) => {
		// Given a global minimum of 3
		// When I click Add to cart on a simple product in the shop
		// Then the cart holds 3 of it

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a global minimum of 3', async () => {
			api.setOptions( { wcmmq_min_qty: 3 } );
		} );

		await test.step( 'The shopper presses Add to cart in the shop loop', async () => {
			await shopPage.open();
			await shopPage.addToCart( product.name );
		} );

		await test.step( 'The cart holds 3', async () => {
			await cart.open();
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'3'
			);
		} );
	} );

	test( 'customer adds the step quantity from the shop page when there is no minimum', async ( {
		api,
		shopPage,
		cart,
	} ) => {
		const product = await addSimpleProduct( api );

		await test.step( 'With a step of 4 the shopper adds from the shop', async () => {
			api.setOptions( { wcmmq_min_qty: 0, wcmmq_step: 4 } );
			await shopPage.open();
			await shopPage.addToCart( product.name );
		} );

		await test.step( 'The cart holds 4', async () => {
			await cart.open();
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'4'
			);
		} );
	} );

	test.fixme( 'customer tops up the cart line to the next valid quantity from the shop page', async () => {
		// Given a minimum of 3, a step of 3 and 3 of the product in the cart
		// When I click Add to cart on that product in the shop
		// Then the cart line is 6
	} );

	test.fixme( 'customer adds the minimum from the shop page link when AJAX add to cart is off', async () => {
		// Given AJAX add to cart is switched off and a global minimum of 3
		// When I follow Add to cart on a simple product in the shop
		// Then the link carries a quantity of 3
		// And the cart holds 3 of it
	} );

	test.fixme( 'customer adds one of an excluded product from the shop page', async () => {
		// Given a global minimum of 3 and an excluded product
		// When I click Add to cart on the excluded product in the shop
		// Then the cart holds 1 of it with no notice
	} );

	test.fixme( 'customer is sent to choose options for a variable product in the shop', async () => {
		// Given a global minimum of 3 and a variable product
		// When I look at its shop button
		// Then it reads Select options and carries no quantity of 3
	} );

	test.fixme( 'customer cannot add past the maximum from the shop page', async () => {
		// Given a maximum of 5 and 5 of the product in the cart
		// When I click Add to cart on that product in the shop
		// Then I see the maximum notice naming 5
		// And the cart keeps 5
	} );
} );

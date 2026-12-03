/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import { addSimpleProduct, meta } from '../../utils/data/catalogue';

test.describe( 'Block cart, mini-cart and express checkout', () => {
	// These journeys are about the block cart, checkout and mini-cart, so the classic states skip them.
	test.beforeEach( ( {}, testInfo ) => {
		test.skip(
			! testInfo.project.name.includes( '-blocks' ),
			'A blocks-state journey'
		);
	} );

	test( 'customer cannot move a block cart line below the minimum, above the maximum or off the step', async ( {
		api,
		productPage,
		cart,
	} ) => {
		const product = await addSimpleProduct( api, {
			meta_data: meta( {
				_wcmmq_enable: 'yes',
				_wcmmq_min_qty: 2,
				_wcmmq_max_qty: 6,
				_wcmmq_step: 2,
			} ),
		} );

		await test.step( 'The shopper adds 4', async () => {
			await productPage.open( product );
			await productPage.addToCart( 4 );
			await cart.open();
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'4'
			);
		} );

		await test.step( 'Up moves by 2 and stops at 6', async () => {
			await cart.step( product.name, 'up' );
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'6'
			);
			await expect(
				cart.stepButton( product.name, 'up' )
			).toBeDisabled();
		} );

		await test.step( 'Down moves by 2 and stops at 2', async () => {
			await cart.step( product.name, 'down' );
			await cart.step( product.name, 'down' );
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'2'
			);
			await expect(
				cart.stepButton( product.name, 'down' )
			).toBeDisabled();
		} );
	} );

	test.fixme( 'customer sees an excluded product go down to 1 in the block cart', async () => {
		// Given a global minimum of 3 and 3 of an excluded product in the block cart
		// When I press the minus button until it stops
		// Then the line is 1
	} );

	test.fixme( 'customer sees a variation line use the limits of its parent in the block cart', async () => {
		// Given a parent minimum of 3, maximum of 6 and step of 3 and a variation line of 3
		// When I press the plus and minus buttons on the line
		// Then the line moves between 3 and 6 by 3
	} );

	test.fixme( 'customer is told when a block cart line is under its minimum (T004)', async () => {
		// Given a global minimum of 3 and a line of 1 added before the limit was set
		// When I open the block cart page
		// Then I see "The minimum required quantity for the product is 3."
		// And the block cart does not silently raise the line
	} );

	test.fixme( 'customer cannot check out from the mini-cart while a limit is broken (T004)', async ( {
		api,
		productPage,
		shopPage,
		miniCart,
	} ) => {
		// Given a global minimum of 3 and a line of 1
		// When I open the mini-cart drawer
		// Then I see the minimum notice or no usable Checkout button

		// T004: the drawer offers a usable Checkout button and no notice (no Store API cart hook in Cart.php:33-35).
		const product = await addSimpleProduct( api );

		await test.step( 'The shopper holds 3 and the minimum rises to 4', async () => {
			api.setOptions( { wcmmq_min_qty: 3 } );
			await productPage.open( product );
			await productPage.addToCart( 3 );
			api.setOptions( { wcmmq_min_qty: 4 } );
		} );

		await test.step( 'The mini-cart shows the notice or no usable checkout button', async () => {
			await shopPage.open();
			await miniCart.open();

			if ( ( await miniCart.checkoutButton().count() ) > 0 ) {
				await expect( miniCart.drawer() ).toContainText(
					/minimum required quantity.*\b4\b/i
				);
			}
		} );
	} );

	test.fixme( 'customer cannot start an express payment while a limit is broken', async ( {
		api,
		productPage,
		cart,
		checkout,
	} ) => {
		// Given a global minimum of 3 and a line of 1
		// When I look at the express payment buttons
		// Then none of them can start a payment

		// Harness gap: the site has only Check payments (setup.js:58), so no express button can render and this cannot fail.
		const product = await addSimpleProduct( api );

		await test.step( 'The shopper holds 3 and the minimum rises to 4', async () => {
			api.setOptions( { wcmmq_min_qty: 3 } );
			await productPage.open( product );
			await productPage.addToCart( 3 );
			api.setOptions( { wcmmq_min_qty: 4 } );
		} );

		await test.step( 'No express payment button is on the cart', async () => {
			await cart.open();
			await expect( cart.line( product.name ) ).toBeVisible();
			await expect( cart.expressButtons() ).toHaveCount( 0 );
		} );

		await test.step( 'No express payment button is on checkout', async () => {
			await checkout.open();
			await expect( checkout.placeOrderButton() ).toBeVisible();
			await expect( checkout.expressButtons() ).toHaveCount( 0 );
		} );
	} );

	test.fixme( 'customer cannot place an order from the block cart above the maximum order amount', async () => {
		// Given a maximum order total of 50 and 60 worth of products in the block cart
		// When I press Proceed to checkout
		// Then I see the maximum order total notice naming 50
		// And I stay out of the order-received page
	} );
} );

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

	test.fixme( 'customer is told when a block cart line is under its minimum', async () => {
		// Given a global minimum of 3 and a line of 1 added before the limit was set
		// When I open the block cart page
		// Then I see "The minimum required quantity for the product is 3."
		// And the block cart does not silently raise the line
	} );

	// The checkout names the limit, offers no way to pay, and the store refuses the order it prepares on load.
	const expectRefusedCheckout = async (
		{ checkout, siteWatch },
		notice,
		openCheckout
	) => {
		siteWatch.expectRefusal( 409, '/wc/store/v1/checkout' );
		const refused = checkout.page.waitForResponse(
			( response ) =>
				409 === response.status() &&
				response.url().includes( '/wc/store/v1/checkout' )
		);

		await openCheckout();
		await refused;
		await expect(
			checkout.errors().filter( { hasText: notice } )
		).toHaveCount( 1 );
		await expect( checkout.page.getByRole( 'radio' ) ).toHaveCount( 0 );
	};

	test( 'customer cannot check out from the mini-cart while a limit is broken', async ( {
		api,
		productPage,
		shopPage,
		miniCart,
		checkout,
		siteWatch,
	} ) => {
		const product = await addSimpleProduct( api );
		const notice = /minimum allowed order total value is .*50/i;

		await test.step( 'The shopper holds 2 for 20 and an order must be worth 50', async () => {
			await productPage.open( product );
			await productPage.addToCart( 2 );
			api.setOptions( { wcmmq_min_cart_total: 50 } );
		} );

		await test.step( 'The mini-cart shows the notice once', async () => {
			await shopPage.open();
			await miniCart.open();
			await expect( miniCart.errors() ).toHaveCount( 1 );
			await expect( miniCart.errors() ).toContainText( notice );
		} );

		await test.step( 'Its Checkout button leads to the same refusal', async () => {
			await expectRefusedCheckout( { checkout, siteWatch }, notice, () =>
				miniCart.checkoutButton().click()
			);
		} );
	} );

	test( 'customer cannot start an express payment while a limit is broken', async ( {
		api,
		productPage,
		cart,
		checkout,
		siteWatch,
	} ) => {
		const product = await addSimpleProduct( api );
		const notice = /minimum allowed order total value is .*50/i;

		await test.step( 'With every limit met the cart offers an express button', async () => {
			api.setOptions( { wcmmq_e2e_express: 1 } );
			await productPage.open( product );
			await productPage.addToCart( 2 );
			await cart.open();
			await expect( cart.expressButtons().first() ).toBeVisible();
		} );

		await test.step( 'Under the minimum order amount the cart names it and offers none', async () => {
			api.setOptions( { wcmmq_min_cart_total: 50 } );
			await cart.open();
			await expect( cart.errors() ).toHaveCount( 1 );
			await expect( cart.errors() ).toContainText( notice );
			await expect( cart.expressButtons() ).toHaveCount( 0 );
		} );

		await test.step( 'The express button is back once the cart meets it', async () => {
			await cart.setQuantity( product.name, 5 );
			await expect( cart.expressButtons().first() ).toBeVisible();
			await cart.setQuantity( product.name, 2 );
			await expect( cart.expressButtons() ).toHaveCount( 0 );
		} );

		await test.step( 'Checkout names it and offers no way to pay', async () => {
			await expectRefusedCheckout( { checkout, siteWatch }, notice, () =>
				checkout.open()
			);
			await expect( checkout.expressButtons() ).toHaveCount( 0 );
		} );
	} );

	test( 'customer cannot place an order from the block cart above the maximum order amount', async ( {
		api,
		productPage,
		cart,
		checkout,
		siteWatch,
	} ) => {
		const product = await addSimpleProduct( api );
		const notice = /maximum allowed order total value is .*50/i;

		await test.step( 'The shopper holds 6 for 60 and an order may be worth 50', async () => {
			await productPage.open( product );
			await productPage.addToCart( 6 );
			api.setOptions( { wcmmq_max_cart_total: 50 } );
		} );

		await test.step( 'Proceed to checkout leads to the refusal', async () => {
			await cart.open();
			await expect( cart.errors() ).toContainText( notice );
			await expectRefusedCheckout( { checkout, siteWatch }, notice, () =>
				cart.proceedButton().click()
			);
		} );
	} );
} );

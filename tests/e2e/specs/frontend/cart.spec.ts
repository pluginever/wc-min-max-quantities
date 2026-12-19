/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import {
	addSimpleProduct,
	addVariableProduct,
	meta,
	orderCount,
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

test.describe( 'Cart page', () => {
	test.fixme( 'customer sees the cart line quantity input use the product limits', async () => {
		// Given a minimum of 3, a maximum of 5 and a step of 1
		// When I open the cart page with the product in it
		// Then the line quantity input has min 3 and max 5
	} );

	test.fixme( 'customer is held to the order amount including cents (T004)', async () => {
		// Given a maximum order total of 49.99 and 49.50 worth of products in the cart
		// When I open the cart page
		// Then I see no maximum order total notice
		// And a minimum order total of 49.99 with 49.50 in the cart shows the minimum notice
	} );

	test( 'customer cannot raise a cart line above the maximum', async ( {
		api,
		productPage,
		cart,
	}, testInfo ) => {
		// Given a maximum of 5 and a line of 3
		// When I set the line to 6 and update the cart
		// Then I see "The maximum allowed quantity for the product is 5."
		// And there is no Proceed to checkout button

		test.fixme(
			testInfo.project.name.startsWith( 'pro:' ),
			'T005, with Pro on: the cart page shows no notice and still offers Proceed to checkout; the notice first shows on the checkout page.'
		);

		const product = await addSimpleProduct( api );

		await test.step( 'The shopper adds 5 under a maximum of 5', async () => {
			await fillCart( { api, productPage }, product, 5, {
				wcmmq_min_qty: 1,
				wcmmq_max_qty: 5,
			} );
		} );

		await test.step( 'Setting the line to 6 shows the maximum notice', async () => {
			await cart.open();
			await cart.setQuantity( product.name, 6 );

			if ( await cart.isBlocks() ) {
				// The block cart's input holds the line at its maximum, so 6 is never kept.
				await expect( cart.lineQuantity( product.name ) ).toHaveValue(
					'5'
				);

				return;
			}

			await expect( cart.errors().first() ).toContainText(
				/maximum allowed quantity.*\b5\b/i
			);
			await expect( cart.proceedButton() ).toHaveCount( 0 );
		} );
	} );

	test( 'customer cannot lower a cart line below the minimum @smoke', async ( {
		api,
		productPage,
		cart,
		checkout,
	}, testInfo ) => {
		// Given a minimum of 3 and a line of 3
		// When I set the line to 1 and update the cart
		// Then I see "The minimum required quantity for the product is 3."
		// And there is no Proceed to checkout button

		test.fixme(
			testInfo.project.name.startsWith( 'pro:' ),
			'T005, with Pro on: the cart page shows no notice and still offers Proceed to checkout; the notice first shows on the checkout page.'
		);

		const product = await addSimpleProduct( api );
		const before = await orderCount( api );

		await test.step( 'The shopper adds 3 under a minimum of 3', async () => {
			await fillCart( { api, productPage }, product, 3, {
				wcmmq_min_qty: 3,
			} );
		} );

		const heldByBlocks =
			await test.step( 'Lowering the line to 1 shows the minimum notice', async () => {
				await cart.open();
				await cart.setQuantity( product.name, 1 );

				if ( await cart.isBlocks() ) {
					// The block cart's input holds the line at its minimum, so 1 is never kept and the cart stays valid.
					await expect(
						cart.lineQuantity( product.name )
					).toHaveValue( '3' );

					return true;
				}

				await expect( cart.errors().first() ).toContainText(
					/minimum required quantity.*\b3\b/i
				);
				await expect( cart.proceedButton() ).toHaveCount( 0 );

				return false;
			} );

		if ( heldByBlocks ) {
			return;
		}

		await test.step( 'The order cannot be placed', async () => {
			await expectNotPlaced(
				{ api, checkout, cart },
				/minimum required quantity.*\b3\b/i,
				before
			);
		} );
	} );

	test.fixme( 'customer cannot keep a cart line off the step', async () => {
		// Given a step of 2 and a line of 2
		// When I set the line to 3 and update the cart
		// Then I see "must be bought in groups of 2. Please increase or decrease the quantity to continue."
		// And there is no Proceed to checkout button
	} );

	test.fixme( 'customer sees one notice per violation in the cart (T004)', async () => {
		// Given a minimum of 3 and a line of 1
		// When I open the cart page
		// Then the minimum notice appears exactly once
	} );

	test.fixme( 'customer sees other store notices unaffected when a limit is broken', async () => {
		// Given a minimum of 3, a line of 1 and an applied coupon
		// When I open the cart page
		// Then the limit notice and the coupon message both show
	} );

	test( 'customer sees two variations of one product count together toward the parent minimum (T004)', async ( {
		api,
		productPage,
		cart,
	}, testInfo ) => {
		// Given a parent minimum of 4 with 2 Small and 2 Large in the cart
		// When I open the cart page
		// Then I see no notice and Proceed to checkout is available

		test.fixme(
			! testInfo.project.name.startsWith( 'pro' ),
			'T004: the first 2 Small is refused with the minimum notice (Cart.php:348 counts only the add, not a sibling variation).'
		);
		test.fixme(
			testInfo.project.name.startsWith( 'pro' ),
			'T005, with Pro on: this passes but proves nothing until J4 and J9 are repaired, as Pro checks no minimum at add to cart and shows no notice on the cart page.'
		);
		const product = await addVariableProduct( api );

		await api.rest( {
			method: 'PUT',
			path: `/wc/v3/products/${ product.id }`,
			data: {
				meta_data: meta( { _wcmmq_enable: 'yes', _wcmmq_min_qty: 4 } ),
			},
		} );

		await test.step( 'The shopper adds 2 Small and 2 Large', async () => {
			for ( const size of [ 'Small', 'Large' ] ) {
				await productPage.open( product );
				await productPage.chooseVariation( 'Size', size );
				await productPage.submitPastBrowser( 2 );
				await expect( productPage.errors() ).toHaveCount( 0 );
			}
		} );

		await test.step( 'The cart shows no notice', async () => {
			await cart.open();
			await expect( cart.errors() ).toHaveCount( 0 );
			await expect( cart.proceedButton() ).toBeVisible();
		} );
	} );

	test.fixme( 'customer can buy an excluded product in any quantity', async () => {
		// Given a global minimum of 3 and 1 of an excluded product in the cart
		// When I open the cart page
		// Then I see no notice and Proceed to checkout is available
	} );

	test.fixme( 'customer with only excluded products is held to the order limits (T004)', async () => {
		// Given a minimum order quantity of 4 and 2 of an excluded product
		// When I open the cart page
		// Then I see the minimum order quantity notice naming 4
	} );

	test( 'customer sees the same reason on the cart page and the checkout page', async ( {
		api,
		productPage,
		cart,
		checkout,
	}, testInfo ) => {
		// Given a minimum of 3 and a line of 1
		// When I open the cart page
		// And I open the checkout page
		// Then both pages show "The minimum required quantity for the product is 3."

		test.fixme(
			testInfo.project.name.startsWith( 'pro:' ),
			'T005, with Pro on: the cart page shows no notice and still offers Proceed to checkout; the notice first shows on the checkout page.'
		);
		test.fixme(
			testInfo.project.name.includes( '-blocks' ),
			'T004, blocks: the block cart silently raises the line to the new minimum and shows no notice on the cart or checkout (Cart.php:33 only filters the Store API limits).'
		);

		const product = await addSimpleProduct( api );
		const notice = /minimum required quantity.*\b4\b/i;

		await test.step( 'The shopper holds 3 and the minimum rises to 4', async () => {
			await fillCart( { api, productPage }, product, 3, {
				wcmmq_min_qty: 4,
			} );
		} );

		await test.step( 'The cart page names 4', async () => {
			await cart.open();
			await expect( cart.errors().first() ).toContainText( notice );
		} );

		await test.step( 'The checkout page names 4', async () => {
			await checkout.open();
			await expect(
				checkout.errors().or( cart.errors() ).first()
			).toContainText( notice );
		} );
	} );
} );

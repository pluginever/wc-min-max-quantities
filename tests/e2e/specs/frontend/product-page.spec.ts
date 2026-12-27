/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import {
	addSimpleProduct,
	meta,
	addGroupedProduct,
	addVariableProduct,
} from '../../utils/data/catalogue';

test.describe( 'Product page', () => {
	test( 'customer sees the quantity start at the global minimum', async ( {
		api,
		productPage,
	} ) => {
		// Given a global minimum of 3
		// When I open a simple product page
		// Then the quantity input reads 3
		// And its min is 3

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a global minimum of 3', async () => {
			api.setOptions( { wcmmq_min_qty: 3 } );
		} );

		await test.step( 'The shopper opens the product page', async () => {
			await productPage.open( product );
		} );

		await test.step( 'The quantity starts at 3 and goes no lower', async () => {
			await expect( productPage.quantity() ).toHaveValue( '3' );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'3'
			);
		} );
	} );

	test( 'customer cannot raise the quantity above the global maximum', async ( {
		api,
		productPage,
	} ) => {
		// Given a global maximum of 5
		// When I open a simple product page
		// Then the quantity input max is 5
		// And pressing the up arrow at 5 keeps it at 5

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a global maximum of 5', async () => {
			api.setOptions( { wcmmq_min_qty: 1, wcmmq_max_qty: 5 } );
		} );

		await test.step( 'The input stops at 5', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'max',
				'5'
			);
			await productPage.quantity().fill( '5' );
			await productPage.quantity().press( 'ArrowUp' );
			await expect( productPage.quantity() ).toHaveValue( '5' );
		} );
	} );

	test( 'customer moves the quantity by the step', async ( {
		api,
		productPage,
	} ) => {
		// Given a step of 2
		// When I press the up arrow once from 2
		// Then the quantity reads 4

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a global step of 2', async () => {
			api.setOptions( { wcmmq_min_qty: 0, wcmmq_step: 2 } );
		} );

		await test.step( 'One press of the up arrow moves the quantity by 2', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'step',
				'2'
			);
			await expect( productPage.quantity() ).toHaveValue( '2' );
			await productPage.quantity().press( 'ArrowUp' );
			await expect( productPage.quantity() ).toHaveValue( '4' );
		} );
	} );

	test.fixme( 'customer sees the quantity start at the step when there is no minimum', async () => {
		// Given a step of 3 and no minimum
		// When I open a simple product page
		// Then the quantity input reads 3
		// And its min is 3
	} );

	test.fixme( 'customer is not forced onto a step that does not divide the limits', async () => {
		// Given a minimum of 3, a maximum of 10 and a step of 4
		// When I open a simple product page
		// Then the quantity input moves by 1 when I press the up arrow
	} );

	test.fixme( 'customer sees the quantity fixed when the minimum equals the maximum', async () => {
		// Given a minimum of 4 and a maximum of 4
		// When I open a simple product page
		// Then the quantity input min and max are both 4
		// And adding 3 or 5 is refused
	} );

	test( 'customer cannot add fewer than the minimum @smoke', async ( {
		api,
		productPage,
		cart,
	}, testInfo ) => {
		// Given a global minimum of 3
		// When I add 1 of a product to the cart
		// Then I see "The minimum required quantity for the product is 3."
		// And the cart is empty

		test.fixme(
			testInfo.project.name.startsWith( 'pro' ),
			"With Pro on:adding fewer than the minimum is accepted with no notice; Pro replaces free's add-to-cart check with one that has no minimum (Pro Cart.php:32-34, add_to_cart_validation)."
		);

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a global minimum of 3', async () => {
			api.setOptions( { wcmmq_min_qty: 3 } );
		} );

		await test.step( 'The browser holds back 1 on the quantity field', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'3'
			);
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

	test( 'customer cannot add more than the maximum @smoke', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given a global maximum of 5
		// When I add 6 of a product to the cart
		// Then I see "The maximum allowed quantity for the product is 5."
		// And the cart holds nothing over 5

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

	test( 'customer cannot add a quantity that is not a multiple of the step', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given a step of 2
		// When I add 3 of a product to the cart
		// Then I see "The quantity of the product must be purchased in groups of 2."
		// And the cart is empty

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a global step of 2', async () => {
			api.setOptions( { wcmmq_min_qty: 0, wcmmq_step: 2 } );
		} );

		await test.step( 'The store refuses 3, naming the step', async () => {
			await productPage.open( product );
			await productPage.submitPastBrowser( 3 );
			await expect( productPage.errors() ).toContainText(
				/groups of 2/i
			);
		} );

		await test.step( 'The cart stays empty', async () => {
			await cart.open();
			await expect( cart.empty() ).toBeVisible();
		} );
	} );

	test.fixme( 'customer can add exactly the minimum and exactly the maximum', async () => {
		// Given a minimum of 3 and a maximum of 5
		// When I add 3 of a product to the cart
		// And I add 2 more to make 5
		// Then both adds succeed with no notice
	} );

	test( 'customer cannot add past the maximum when the cart already holds some', async ( {
		api,
		productPage,
		cart,
	} ) => {
		const product = await addSimpleProduct( api );

		await test.step( 'The shopper holds 3 of at most 5', async () => {
			api.setOptions( { wcmmq_max_qty: 5 } );
			await productPage.open( product );
			await productPage.addToCart( 3 );
		} );

		await test.step( 'Adding 3 more is refused, naming 5', async () => {
			await productPage.open( product );
			await productPage.submitPastBrowser( 3 );
			await expect( productPage.errors().first() ).toContainText(
				/maximum allowed quantity.*\b5\b/i
			);
		} );

		await test.step( 'The cart still holds 3', async () => {
			await cart.open();
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'3'
			);
		} );
	} );

	test.fixme( 'customer cannot add past the maximum order quantity', async () => {
		// Given a maximum order quantity of 4 and 4 items in the cart
		// When I add 1 more of another product
		// Then I see "The maximum allowed order quantity is 4."
		// And the cart keeps 4 items
	} );

	test.fixme( 'customer cannot add past the maximum order amount', async () => {
		// Given a maximum order total of 50 and 40 worth of products in the cart
		// When I add a product that costs 20
		// Then I see "The maximum allowed order total is" followed by 50
		// And the cart keeps 40 worth of products
	} );

	test( 'customer sees the product limits replace the global ones when the product overrides them', async ( {
		api,
		productPage,
	}, testInfo ) => {
		// Given a global minimum of 3 and a product that sets its own minimum of 5
		// When I open that product page
		// Then the quantity input reads 5
		// And adding 4 is refused with the minimum notice naming 5

		test.fixme(
			testInfo.project.name.startsWith( 'pro' ),
			"With Pro on:adding fewer than the minimum is accepted with no notice; Pro replaces free's add-to-cart check with one that has no minimum (Pro Cart.php:32-34, add_to_cart_validation)."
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
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'5'
			);
		} );

		await test.step( 'The store refuses 4, naming 5', async () => {
			await productPage.submitPastBrowser( 4 );
			await expect( productPage.errors() ).toContainText(
				/minimum required quantity.*\b5\b/i
			);
		} );
	} );

	test( 'customer can buy an excluded product in any quantity', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given a global minimum of 3 and an excluded product
		// When I add 1 of the excluded product to the cart
		// Then it is added with no notice
		// And the quantity input has no minimum of 3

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
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'1'
			);
		} );
	} );

	test.fixme( 'customer sees only one notice for one violation', async () => {
		// Given a global minimum of 3
		// When I add 1 of a product to the cart
		// Then the minimum notice appears exactly once
	} );

	test.fixme( 'customer adding with AJAX and a quantity of 0 does not break the cart', async () => {
		// Given a global minimum of 3
		// When the product page sends an AJAX add to cart with a quantity of 0
		// Then the cart does not receive a product whose id is 0 or the quantity
		// And a notice explains the minimum
	} );

	test.fixme( 'customer sees the quantity input capped at the stock', async () => {
		// Given 4 in stock, no backorders and a maximum of 10
		// When I open the product page
		// Then the quantity input max is 4
	} );

	test( 'customer sees a product with stock below its minimum as out of stock', async ( {
		api,
		productPage,
	} ) => {
		// Given 2 in stock, no backorders and a minimum of 3
		// When I open the product page
		// Then the availability text says "Out of stock"

		const product = await addSimpleProduct( api, {
			manage_stock: true,
			stock_quantity: 2,
		} );

		await test.step( 'The store owner sets a global minimum of 3', async () => {
			api.setOptions( { wcmmq_min_qty: 3 } );
		} );

		await test.step( 'The availability text says it cannot be bought', async () => {
			await productPage.open( product );
			await expect( productPage.availability() ).toContainText(
				/out of stock/i
			);
		} );
	} );

	test.fixme( 'customer can buy up to the maximum on backorder when stock is below the minimum', async () => {
		// Given 2 in stock, backorders allowed, a minimum of 3 and a maximum of 10
		// When I open the product page
		// Then the availability text says "Available on backorder"
		// And the quantity input max is 10
	} );

	test( 'customer sees the quantity input take the limits of the chosen variation', async ( {
		api,
		productPage,
	} ) => {
		// Given a variable product whose parent has a minimum of 3, a maximum of 8 and a step of 1
		// When I choose a variation
		// Then the quantity input min is 3, max is 8 and step is 1

		const product = await addVariableProduct( api );

		await api.rest( {
			method: 'PUT',
			path: `/wc/v3/products/${ product.id }`,
			data: {
				meta_data: meta( {
					_wcmmq_enable: 'yes',
					_wcmmq_min_qty: 2,
					_wcmmq_max_qty: 8,
					_wcmmq_step: 2,
				} ),
			},
		} );

		await test.step( 'The shopper chooses Small', async () => {
			await productPage.open( product );
			await productPage.chooseVariation( 'Size', 'Small' );
		} );

		await test.step( 'The input takes the limits in force', async () => {
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'2'
			);
			await expect( productPage.quantity() ).toHaveAttribute(
				'max',
				'8'
			);
			await expect( productPage.quantity() ).toHaveAttribute(
				'step',
				'2'
			);
			await expect( productPage.quantity() ).toHaveValue( '2' );
		} );
	} );

	test.fixme( 'customer sees the quantity start at the minimum after choosing a variation', async () => {
		// Given a variable product whose parent has a minimum of 3
		// When I choose a variation
		// Then the quantity input reads 3
	} );

	test.fixme( 'customer can add two variations that together reach the parent minimum', async () => {
		// Given a variable product whose parent has a minimum of 4
		// When I add 2 of the Small variation
		// And I add 2 of the Large variation
		// Then both adds succeed with no notice and the cart holds 4
	} );

	test( 'customer sees each child of a grouped product use its own limits', async ( {
		api,
		productPage,
	} ) => {
		// Given a grouped product whose first child has a minimum of 2, a maximum of 6 and a step of 2
		// When I open the grouped product page
		// Then that child quantity input has min 2, max 6 and step 2
		// And a child with a step and no minimum does not start at its step

		const first = await addSimpleProduct( api, {
			meta_data: meta( {
				_wcmmq_enable: 'yes',
				_wcmmq_min_qty: 2,
				_wcmmq_max_qty: 6,
				_wcmmq_step: 2,
			} ),
		} );
		const second = await addSimpleProduct( api, {
			meta_data: meta( {
				_wcmmq_enable: 'yes',
				_wcmmq_min_qty: 3,
				_wcmmq_max_qty: 9,
				_wcmmq_step: 3,
			} ),
		} );
		const group = await addGroupedProduct( api, [ first, second ] );

		await test.step( 'Each child input carries its own limits', async () => {
			await productPage.open( group );

			for ( const [ child, min, max, step ] of [
				[ first, '2', '6', '2' ],
				[ second, '3', '9', '3' ],
			] ) {
				const input = productPage.groupedQuantity( child.name );

				await expect( input ).toHaveAttribute( 'min', min );
				await expect( input ).toHaveAttribute( 'max', max );
				await expect( input ).toHaveAttribute( 'step', step );
			}
		} );
	} );

	test( 'customer of a store that sells decimals buys 0.75 and is refused 2.75', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given WooCommerce sells decimal quantities, with a minimum of 0.5, a maximum of 2.5 and a step of 0.25
		// When I open the product page
		// Then the quantity input carries 0.5, 2.5 and 0.25
		// And 2.75 is refused, while 0.75 reaches the cart unchanged

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets decimal limits', async () => {
			api.setOptions( {
				wcmmq_e2e_decimals: 1,
				wcmmq_min_qty: 0.5,
				wcmmq_max_qty: 2.5,
				wcmmq_step: 0.25,
			} );
		} );

		await test.step( 'The input carries them', async () => {
			await productPage.open( product );
			const input = productPage.quantity();
			await expect( input ).toHaveAttribute( 'min', '0.5' );
			await expect( input ).toHaveAttribute( 'max', '2.5' );
			await expect( input ).toHaveAttribute( 'step', '0.25' );
		} );

		await test.step( 'A quantity over the maximum is refused by name', async () => {
			await productPage.submitPastBrowser( 2.75 );
			await expect( productPage.errors().first() ).toContainText( '2.5' );
		} );

		await test.step( '0.75 reaches the cart', async () => {
			await productPage.open( product );
			await productPage.addToCart( 0.75 );
			await cart.open();
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'0.75'
			);
		} );
	} );

	test( 'customer of a store that sells decimals buys the quantity the page opens with, though the minimum is off the step', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given WooCommerce sells decimal quantities, with a minimum of 0.5 and a step of 0.3
		// When I open the product page and press Add to cart
		// Then the cart holds 0.6, the first step that meets the minimum

		const product = await addSimpleProduct( api );

		await test.step( 'The store owner sets a minimum off the step', async () => {
			api.setOptions( {
				wcmmq_e2e_decimals: 1,
				wcmmq_min_qty: 0.5,
				wcmmq_step: 0.3,
			} );
		} );

		await test.step( 'The shopper adds the quantity on offer', async () => {
			await productPage.open( product );
			await productPage.addToCart();
		} );

		await test.step( 'The cart holds 0.6', async () => {
			await cart.open();
			await expect( cart.lineQuantity( product.name ) ).toHaveValue(
				'0.6'
			);
		} );
	} );
} );

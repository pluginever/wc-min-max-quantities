/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addSimpleProduct,
	addVariableProduct,
	meta,
	orderCount,
} = require( '../../support/data/catalogue' );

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

test( 'J9 | Raising a cart line above the maximum in the cart is refused', async ( {
	api,
	productPage,
	cart,
}, testInfo ) => {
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

test( 'J10 | Lowering a cart line below the minimum blocks checkout with a notice @smoke', async ( {
	api,
	productPage,
	cart,
	checkout,
}, testInfo ) => {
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
				await expect( cart.lineQuantity( product.name ) ).toHaveValue(
					'3'
				);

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

// The whole title is passed, so coverage.js finds the journey number in this file.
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

orderLimit(
	'J11 | An order below the minimum order quantity cannot be placed @smoke',
	{
		quantity: 2,
		limits: { wcmmq_min_cart_qty: 4 },
		notice: /minimum required quantity in the cart is 4/i,
	}
);
orderLimit(
	'J12 | An order above the maximum order quantity cannot be placed',
	{
		quantity: 5,
		limits: { wcmmq_max_cart_qty: 4 },
		notice: /maximum allowed order quantity is 4/i,
	}
);
orderLimit( 'J13 | An order below the minimum order amount cannot be placed', {
	quantity: 2,
	limits: { wcmmq_min_cart_total: 50 },
	notice: /minimum allowed order total value is .*50/i,
} );
orderLimit( 'J14 | An order above the maximum order amount cannot be placed', {
	quantity: 6,
	limits: { wcmmq_max_cart_total: 50 },
	notice: /maximum allowed order total value is .*50/i,
} );

test( "J16 | Two variations of one product count together toward the parent's minimum", async ( {
	api,
	productPage,
	cart,
}, testInfo ) => {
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

test( 'J23 | A cart that breaks a limit shows the reason on the cart page and on the checkout page', async ( {
	api,
	productPage,
	cart,
	checkout,
}, testInfo ) => {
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

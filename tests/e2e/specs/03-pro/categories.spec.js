/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addCategory,
	addSimpleProduct,
	meta,
	orderCount,
} = require( '../../support/data/catalogue' );

// A category and products in it, each added to the cart under no limit.
const fillFromCategory = async ( { api, productPage }, quantities, price ) => {
	const category = await addCategory( api );
	const products = [];

	for ( const quantity of quantities ) {
		const product = await addSimpleProduct( api, {
			price,
			categories: [ { id: category.id } ],
		} );

		await productPage.open( product );
		await productPage.addToCart( quantity );
		await expect( productPage.errors() ).toHaveCount( 0 );
		products.push( product );
	}

	return { category, products };
};

const expectBlocked = async ( { api, cart, checkout }, notice, before ) => {
	await cart.open();
	await expect( cart.errors().first() ).toContainText( notice );
	await expect( cart.proceedButton() ).toHaveCount( 0 );
	await checkout.open();
	await expect( checkout.page ).not.toHaveURL( /order-received/ );
	expect( await orderCount( api ) ).toBe( before );
};

test( 'J52 | A category minimum quantity blocks checkout until met @pro', async ( {
	api,
	productPage,
	cart,
	checkout,
} ) => {
	const before = await orderCount( api );
	const { category, products } = await fillFromCategory(
		{ api, productPage },
		[ 2 ]
	);

	api.setTermMeta( category.id, {
		_wcmmq_category_limits: 'yes',
		_wcmmq_min_cat_qty: 5,
	} );

	await test.step( 'With 2 from the category, checkout is blocked and the category is named', async () => {
		await expectBlocked(
			{ api, cart, checkout },
			new RegExp( `at least 5 items from the ${ category.name }` ),
			before
		);
	} );

	await test.step( 'With 5, the cart goes to checkout', async () => {
		await cart.open();
		await cart.setQuantity( products[ 0 ].name, 5 );
		await expect( cart.errors() ).toHaveCount( 0 );
		await expect( cart.proceedButton() ).toBeVisible();
	} );
} );

test( 'J53 | A category maximum amount blocks checkout when passed @pro', async ( {
	api,
	productPage,
	cart,
	checkout,
} ) => {
	const before = await orderCount( api );
	const { category } = await fillFromCategory(
		{ api, productPage },
		[ 6 ],
		'10.00'
	);

	api.setTermMeta( category.id, {
		_wcmmq_category_limits: 'yes',
		_wcmmq_max_cat_total: 50,
	} );

	await test.step( 'With 60 from the category, checkout is blocked and 50 is named', async () => {
		await expectBlocked(
			{ api, cart, checkout },
			/maximum of .*50.* worth of products/i,
			before
		);
	} );
} );

test( 'J57 | A product excluded from category rules is not counted toward them @pro', async ( {
	api,
	productPage,
	cart,
} ) => {
	const { category, products } = await fillFromCategory(
		{ api, productPage },
		[ 2, 2 ]
	);

	api.setTermMeta( category.id, {
		_wcmmq_category_limits: 'yes',
		_wcmmq_max_cat_qty: 3,
	} );

	await test.step( 'With 4 from the category, the maximum of 3 is broken', async () => {
		await cart.open();
		await expect( cart.errors().first() ).toContainText(
			/maximum of 3 .*items from the/i
		);
	} );

	await test.step( 'With one product excluded from category rules, its 2 are not counted', async () => {
		await api.rest( {
			method: 'PUT',
			path: `/wc/v3/products/${ products[ 0 ].id }`,
			data: {
				meta_data: meta( { _wcmmq_ignore_category_rules: 'yes' } ),
			},
		} );
		await cart.open();
		await expect( cart.errors() ).toHaveCount( 0 );
		await expect( cart.proceedButton() ).toBeVisible();
	} );
} );

test( "J67 | A category's minimum and maximum number of different products blocks checkout until met @pro", async ( {
	api,
	productPage,
	cart,
} ) => {
	const { category } = await fillFromCategory(
		{ api, productPage },
		[ 1, 1 ]
	);

	await test.step( 'With 2 different products under a minimum of 3, checkout is blocked', async () => {
		api.setTermMeta( category.id, {
			_wcmmq_category_limits: 'yes',
			_wcmmq_min_cat_products: 3,
		} );
		await cart.open();
		await expect( cart.errors().first() ).toContainText(
			/at least 3 .*products from the/i
		);
		await expect( cart.proceedButton() ).toHaveCount( 0 );
	} );

	await test.step( 'With 2 different products over a maximum of 1, checkout is blocked', async () => {
		api.setTermMeta( category.id, {
			_wcmmq_min_cat_products: 0,
			_wcmmq_max_cat_products: 1,
		} );
		await cart.open();
		await expect( cart.errors().first() ).toContainText(
			/maximum of 1 .*products from the/i
		);
		await expect( cart.proceedButton() ).toHaveCount( 0 );
	} );
} );

test( 'J68 | Switching category limits off storewide stops every category limit @pro', async ( {
	api,
	productPage,
	cart,
} ) => {
	const { category } = await fillFromCategory( { api, productPage }, [ 2 ] );

	api.setTermMeta( category.id, {
		_wcmmq_category_limits: 'yes',
		_wcmmq_min_cat_qty: 5,
	} );

	await test.step( 'The cart breaks the category minimum', async () => {
		await cart.open();
		await expect( cart.errors().first() ).toContainText(
			/at least 5 items/
		);
	} );

	await test.step( 'With category limits switched off, the same cart goes to checkout', async () => {
		api.setOptions( { wcmmq_ignore_category_limits: 'yes' } );
		await cart.open();
		await expect( cart.errors() ).toHaveCount( 0 );
		await expect( cart.proceedButton() ).toBeVisible();
	} );
} );

/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addCoupon,
	addSimpleProduct,
	addVariableProduct,
	meta,
} = require( '../../support/data/catalogue' );

// The list is drawn only with a heading (Products.php:55); saving the Advanced tab stores both.
const LIST_ON = {
	wcmmq_enable_product_message: 'yes',
	wcmmq_rules_conditions_message: 'Please note the following rules:',
};

test( 'J58 | The limits list shows on the product page at the chosen position @pro', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );

	api.setOptions( {
		wcmmq_min_qty: 2,
		wcmmq_max_qty: 8,
		...LIST_ON,
	} );

	for ( const position of [ 'before', 'after' ] ) {
		await test.step( `Set to ${ position }, the list is ${ position } the add to cart form`, async () => {
			api.setOptions( { wcmmq_product_message_position: position } );
			await productPage.open( product );
			await expect( productPage.limitsList() ).toContainText( /2/ );
			await expect( productPage.limitsList() ).toContainText( /8/ );
			expect( await productPage.limitsListIs() ).toBe( position );
		} );
	}
} );

test( 'J59 | Choosing a variation updates the limits list @pro', async ( {
	api,
	productPage,
} ) => {
	const product = await addVariableProduct( api );

	api.setOptions( LIST_ON );
	await api.rest( {
		method: 'PUT',
		path: `/wc/v3/products/${ product.id }/variations/${ product.variationIds[ 0 ] }`,
		data: {
			meta_data: meta( { _wcmmq_enable: 'yes', _wcmmq_min_qty: 7 } ),
		},
	} );

	await test.step( 'Choosing Small shows its minimum of 7', async () => {
		await productPage.open( product );
		await productPage.chooseVariation( 'Size', 'Small' );
		await expect( productPage.limitsList().last() ).toContainText( /7/ );
	} );
} );

test( 'J60 | A customised notice text appears, with its placeholder filled @pro', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );

	api.setOptions( {
		wcmmq_max_qty: 3,
		wcmmq_max_qty_notice: 'Only {max_qty} of {product_name} per shopper.',
	} );

	await test.step( 'Asking for 4 shows the custom text with 3 and the product named', async () => {
		await productPage.open( product );
		await productPage.submitPastBrowser( 4 );
		await expect( productPage.errors().first() ).toContainText(
			`Only 3 of ${ product.name }`
		);
		await expect( productPage.errors().first() ).toContainText(
			'per shopper.'
		);
	} );
} );

test( 'J61 | The minimum order amount is checked after coupons when that setting is on @pro', async ( {
	api,
	productPage,
	cart,
} ) => {
	const product = await addSimpleProduct( api, { price: '10.00' } );
	const coupon = await addCoupon( api, { amount: '15.00' } );
	const notice = /minimum allowed order total value is .*40/i;

	await test.step( 'The shopper holds 50 and takes 15 off with a coupon', async () => {
		await productPage.open( product );
		await productPage.addToCart( 5 );
		await cart.open();
		await cart.applyCoupon( coupon.code );
	} );

	await test.step( 'With the setting off, 35 after the coupon goes to checkout', async () => {
		await cart.open();
		await expect( cart.errors() ).toHaveCount( 0 );
		await expect( cart.proceedButton() ).toBeVisible();
	} );

	await test.step( 'With a minimum of 40 after coupons, checkout is blocked', async () => {
		api.setOptions( { wcmmq_min_total_after_discount: 40 } );
		await cart.open();
		await expect( cart.errors().first() ).toContainText( notice );
		await expect( cart.proceedButton() ).toHaveCount( 0 );
	} );
} );

test( 'J73 | The minimum and maximum labels set in settings are the ones in the limits list @pro', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );

	api.setOptions( {
		wcmmq_min_qty: 2,
		wcmmq_max_qty: 8,
		...LIST_ON,
		wcmmq_min_qty_label: 'Buy at least',
		wcmmq_max_qty_label: 'Buy at most',
	} );

	await test.step( 'The list shows the labels as saved', async () => {
		await productPage.open( product );
		await expect( productPage.limitsList() ).toContainText(
			'Buy at least: 2'
		);
		await expect( productPage.limitsList() ).toContainText(
			'Buy at most: 8'
		);
	} );
} );

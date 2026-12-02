/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addCategory,
	addCustomer,
	addSimpleProduct,
	addVariableProduct,
	meta,
} = require( '../../support/data/catalogue' );

const setMeta = ( api, path, values ) =>
	api.rest( { method: 'PUT', path, data: { meta_data: meta( values ) } } );
const setProduct = ( api, product, values ) =>
	setMeta( api, `/wc/v3/products/${ product.id }`, values );
const setVariation = ( api, product, index, values ) =>
	setMeta(
		api,
		`/wc/v3/products/${ product.id }/variations/${ product.variationIds[ index ] }`,
		values
	);

// A role's limits as the Roles form stores them, for one role.
const roleLimits = ( role, limits ) => ( {
	wcmmq_role_limits: {
		[ role ]: { enable_limits: 'yes', limit_type: 'store_wide', ...limits },
	},
} );

test( 'J50 | A variation with its own limits uses them @pro', async ( {
	api,
	productPage,
} ) => {
	const product = await addVariableProduct( api );

	await setVariation( api, product, 0, {
		_wcmmq_enable: 'yes',
		_wcmmq_min_qty: 3,
		_wcmmq_max_qty: 6,
	} );

	await test.step( 'Choosing Small sets the input to its minimum of 3', async () => {
		await productPage.open( product );
		await productPage.chooseVariation( 'Size', 'Small' );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '3' );
		await expect( productPage.quantity() ).toHaveAttribute( 'max', '6' );
	} );

	await test.step( 'Asking for 7 Small is refused with 6 named', async () => {
		await productPage.submitPastBrowser( 7 );
		await expect( productPage.errors().first() ).toContainText(
			/maximum allowed quantity.*\b6\b/i
		);
	} );

	await test.step( 'Large is not held to them', async () => {
		await productPage.open( product );
		await productPage.chooseVariation( 'Size', 'Large' );
		await productPage.addToCart( 7 );
		await expect( productPage.errors() ).toHaveCount( 0 );
	} );
} );

test( "J51 | A category's default limits apply to its products @pro", async ( {
	api,
	productPage,
} ) => {
	const category = await addCategory( api );
	const product = await addSimpleProduct( api, {
		categories: [ { id: category.id } ],
	} );
	const other = await addSimpleProduct( api );

	api.setTermMeta( category.id, {
		_wcmmq_product_limits: 'yes',
		_wcmmq_min_qty: 4,
	} );

	await test.step( 'A product in the category starts at 4', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveValue( '4' );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '4' );
	} );

	await test.step( 'A product outside it starts at 1', async () => {
		await productPage.open( other );
		await expect( productPage.quantity() ).toHaveValue( '1' );
	} );
} );

test( 'J54 | A role with limits gets them; another role does not @pro', async ( {
	api,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );
	const customer = await addCustomer( api );

	api.setOptions( {
		wcmmq_min_qty: 2,
		...roleLimits( 'customer', { min_qty: 5 } ),
	} );

	await test.step( 'A signed-out shopper gets the global minimum of 2', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '2' );
	} );

	await test.step( 'A customer gets the role minimum of 5', async () => {
		await productPage.signIn( customer );
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '5' );
	} );
} );

test( 'J55 | A guest gets the global limits and no PHP notice @pro', async ( {
	api,
	productPage,
	cart,
} ) => {
	const product = await addSimpleProduct( api );

	api.setOptions( {
		wcmmq_min_qty: 2,
		wcmmq_max_qty: 4,
		...roleLimits( 'customer', { min_qty: 5 } ),
	} );

	await test.step( 'The guest sees 2 to 4 on the product page', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '2' );
		await expect( productPage.quantity() ).toHaveAttribute( 'max', '4' );
	} );

	// The PHP log is read after every step, so a notice on the guest's pages fails here.
	await test.step( 'The guest adds 2 and the cart shows no notice', async () => {
		await productPage.addToCart( 2 );
		await cart.open();
		await expect( cart.errors() ).toHaveCount( 0 );
	} );
} );

test( 'J56 | Precedence: role beats variation beats product beats category beats global @pro', async ( {
	api,
	productPage,
} ) => {
	const category = await addCategory( api );
	const product = await addVariableProduct( api );
	const customer = await addCustomer( api );
	const minimum = async () => {
		await productPage.open( product );
		await productPage.chooseVariation( 'Size', 'Small' );

		return productPage.quantity().getAttribute( 'min' );
	};

	await setProduct( api, product, {} );
	await api.rest( {
		method: 'PUT',
		path: `/wc/v3/products/${ product.id }`,
		data: { categories: [ { id: category.id } ] },
	} );

	await test.step( 'With only the global minimum, it is 2', async () => {
		api.setOptions( { wcmmq_min_qty: 2 } );
		expect( await minimum() ).toBe( '2' );
	} );

	await test.step( 'The category minimum of 3 beats global', async () => {
		api.setTermMeta( category.id, {
			_wcmmq_product_limits: 'yes',
			_wcmmq_min_qty: 3,
		} );
		expect( await minimum() ).toBe( '3' );
	} );

	await test.step( 'The product minimum of 4 beats category', async () => {
		await setProduct( api, product, {
			_wcmmq_enable: 'yes',
			_wcmmq_min_qty: 4,
		} );
		expect( await minimum() ).toBe( '4' );
	} );

	await test.step( 'The variation minimum of 5 beats product', async () => {
		await setVariation( api, product, 0, {
			_wcmmq_enable: 'yes',
			_wcmmq_min_qty: 5,
		} );
		expect( await minimum() ).toBe( '5' );
	} );

	await test.step( 'The role minimum of 6 beats variation', async () => {
		api.setOptions( roleLimits( 'customer', { min_qty: 6 } ) );
		await productPage.signIn( customer );
		expect( await minimum() ).toBe( '6' );
	} );
} );

test( "J65 | A product's minimum and maximum amount are enforced at add to cart and at checkout @pro", async ( {
	api,
	productPage,
	cart,
	checkout,
} ) => {
	const product = await addSimpleProduct( api, { price: '10.00' } );

	await setProduct( api, product, {
		_wcmmq_enable: 'yes',
		_wcmmq_min_total: 30,
		_wcmmq_max_total: 50,
	} );

	await test.step( 'Asking for 6, worth 60, is refused with 50 named', async () => {
		await productPage.open( product );
		await productPage.addToCart( 6 );
		await expect( productPage.errors().first() ).toContainText(
			/maximum allowed total price.*50/i
		);
	} );

	await test.step( 'Holding 2, worth 20, the cart names the minimum of 30', async () => {
		await productPage.open( product );
		await productPage.addToCart( 2 );
		await cart.open();
		await expect( cart.errors().first() ).toContainText(
			/minimum allowed total price.*30/i
		);
		await expect( cart.proceedButton() ).toHaveCount( 0 );
	} );

	await test.step( 'Checkout does not take the order', async () => {
		await checkout.open();
		await expect(
			checkout.errors().or( cart.errors() ).first()
		).toContainText( /minimum allowed total price.*30/i );
	} );
} );

test( 'J66 | With "Allow combination" on, variations of one product count together; with it off, each variation stands alone @pro', async ( {
	api,
	productPage,
	cart,
} ) => {
	const product = await addVariableProduct( api );
	const notice = /minimum allowed quantity.*\b4\b/i;

	await test.step( 'The shopper holds 2 Small and 2 Large', async () => {
		for ( const size of [ 'Small', 'Large' ] ) {
			await productPage.open( product );
			await productPage.chooseVariation( 'Size', size );
			await productPage.addToCart( 2 );
			await expect( productPage.errors() ).toHaveCount( 0 );
		}

		await cart.open();
		await expect( cart.lineQuantity( 'Small' ) ).toHaveValue( '2' );
		await expect( cart.lineQuantity( 'Large' ) ).toHaveValue( '2' );
	} );

	await test.step( 'With combination off, a minimum of 4 refuses the cart', async () => {
		await setProduct( api, product, {
			_wcmmq_enable: 'yes',
			_wcmmq_min_qty: 4,
			_wcmmq_allow_combination: 'no',
		} );
		await cart.open();
		await expect( cart.errors().first() ).toContainText( notice );
	} );

	await test.step( 'With combination on, the same cart passes', async () => {
		await setProduct( api, product, { _wcmmq_allow_combination: 'yes' } );
		await cart.open();
		await expect( cart.errors() ).toHaveCount( 0 );
		await expect( cart.proceedButton() ).toBeVisible();
	} );
} );

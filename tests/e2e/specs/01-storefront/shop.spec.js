/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addGroupedProduct,
	addSimpleProduct,
	addVariableProduct,
	meta,
} = require( '../../support/data/catalogue' );

test( 'J15 | Shop page add-to-cart adds the minimum quantity', async ( {
	api,
	shopPage,
	cart,
} ) => {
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
		await expect( cart.lineQuantity( product.name ) ).toHaveValue( '3' );
	} );
} );

test( "J18 | A grouped product page respects each child's limits", async ( {
	api,
	productPage,
} ) => {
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

test( "J21 | Choosing a variation sets the quantity input to that product's minimum, maximum and step", async ( {
	api,
	productPage,
} ) => {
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
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '2' );
		await expect( productPage.quantity() ).toHaveAttribute( 'max', '8' );
		await expect( productPage.quantity() ).toHaveAttribute( 'step', '2' );
		await expect( productPage.quantity() ).toHaveValue( '2' );
	} );
} );

test( 'J22 | A product whose stock is below its minimum says so in its availability text', async ( {
	api,
	productPage,
} ) => {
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

/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addSimpleProduct,
	addVariableProduct,
	meta,
} = require( '../../support/data/catalogue' );

test( "J31 | Saving a product's own limits persists them", async ( {
	api,
	productEdit,
} ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner overrides the limits and updates', async () => {
		await productEdit.open( product.name );
		await productEdit.fill( {
			_wcmmq_enable: true,
			_wcmmq_min_qty: 5,
			_wcmmq_max_qty: 9,
			_wcmmq_step: 2,
		} );
		await productEdit.update();
	} );

	await test.step( 'The screen shows the override and its three values', async () => {
		await expect( productEdit.input( '_wcmmq_enable' ) ).toBeChecked();
		await expect( productEdit.input( '_wcmmq_min_qty' ) ).toHaveValue(
			'5'
		);
		await expect( productEdit.input( '_wcmmq_max_qty' ) ).toHaveValue(
			'9'
		);
		await expect( productEdit.input( '_wcmmq_step' ) ).toHaveValue( '2' );
	} );
} );

test( 'J32 | Excluding a product persists', async ( { api, productEdit } ) => {
	const product = await addSimpleProduct( api );

	await test.step( 'The store owner ticks Exclude Min/Max Rule and updates', async () => {
		await productEdit.open( product.name );
		await productEdit.fill( { _wcmmq_disable: true } );
		await productEdit.update();
	} );

	await test.step( 'The box is still ticked', async () => {
		await expect( productEdit.input( '_wcmmq_disable' ) ).toBeChecked();
	} );
} );

test.fixme( 'J33 | A maximum lower than the minimum is refused with a message on the field', async ( {
	api,
	productEdit,
} ) => {
	// T004: Actions.php:34-41 saves any number, with no check of the maximum against the minimum.
	const product = await addSimpleProduct( api, {
		meta_data: meta( {
			_wcmmq_enable: 'yes',
			_wcmmq_min_qty: 3,
			_wcmmq_max_qty: 8,
		} ),
	} );

	await test.step( 'The store owner saves a maximum of 2 with a minimum of 5', async () => {
		await productEdit.open( product.name );
		await productEdit.fill( { _wcmmq_min_qty: 5, _wcmmq_max_qty: 2 } );
		await productEdit.updateButton().click();
	} );

	await test.step( 'A message is on the field and the old values stay', async () => {
		await expect( productEdit.notice( /maximum/i ) ).toBeVisible();
		await expect( productEdit.input( '_wcmmq_min_qty' ) ).toHaveValue(
			'3'
		);
		await expect( productEdit.input( '_wcmmq_max_qty' ) ).toHaveValue(
			'8'
		);
	} );
} );

test( 'J39 | The Min/Max panel is on the product edit screen for simple and variable products with the saved values', async ( {
	api,
	productEdit,
} ) => {
	const limits = meta( {
		_wcmmq_enable: 'yes',
		_wcmmq_min_qty: 4,
		_wcmmq_max_qty: 9,
		_wcmmq_step: 1,
	} );
	const simple = await addSimpleProduct( api, { meta_data: limits } );
	const variable = await addVariableProduct( api );

	await api.rest( {
		method: 'PUT',
		path: `/wc/v3/products/${ variable.id }`,
		data: { meta_data: limits },
	} );

	for ( const product of [ simple, variable ] ) {
		await test.step( `The ${ product.type } product shows the panel with its values`, async () => {
			await productEdit.open( product.name );
			await expect( productEdit.input( '_wcmmq_enable' ) ).toBeChecked();
			await expect( productEdit.input( '_wcmmq_min_qty' ) ).toHaveValue(
				'4'
			);
			await expect( productEdit.input( '_wcmmq_max_qty' ) ).toHaveValue(
				'9'
			);
			await expect( productEdit.input( '_wcmmq_step' ) ).toHaveValue(
				'1'
			);
		} );
	}
} );

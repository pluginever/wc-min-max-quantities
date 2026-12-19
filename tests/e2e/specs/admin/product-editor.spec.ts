/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import {
	addSimpleProduct,
	addVariableProduct,
	meta,
} from '../../utils/data/catalogue';

test.describe( 'Product editor Min/Max panel', () => {
	test.fixme( 'administrator sees the Min/Max panel on a simple product', async () => {
		// Given a simple product exists
		// When I open its edit screen and the General tab
		// Then I see Exclude Min/Max Rule and Override Global checkboxes, both unticked
		// And the Minimum quantity, Maximum quantity and Quantity step fields are hidden
	} );

	test.fixme( 'administrator sees the Min/Max panel on a variable product', async () => {
		// Given a variable product exists
		// When I open its edit screen and the General tab
		// Then the same Exclude Min/Max Rule and Override Global checkboxes are shown
	} );

	test.fixme( 'administrator reveals the limit fields by ticking Override Global', async () => {
		// Given the Override Global box is unticked
		// When I tick it
		// Then the Minimum quantity, Maximum quantity and Quantity step fields appear
		// And when I untick it, they hide again
	} );

	test( 'administrator saves a product own limits', async ( {
		api,
		productEdit,
	} ) => {
		// Given a simple product with no override
		// When I tick Override Global, enter a minimum of 2, a maximum of 8 and a step of 2, and click Update
		// Then after the page reloads, Override Global is ticked and the fields hold 2, 8 and 2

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
			await expect( productEdit.input( '_wcmmq_step' ) ).toHaveValue(
				'2'
			);
		} );
	} );

	test( 'administrator sees saved limits on a simple product and a variable product', async ( {
		api,
		productEdit,
	} ) => {
		// Given a simple product and a variable product each saved with a minimum of 2, a maximum of 8 and a step of 2
		// When I open each edit screen
		// Then both panels show Override Global ticked and 2, 8 and 2 in the fields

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
				await expect(
					productEdit.input( '_wcmmq_enable' )
				).toBeChecked();
				await expect(
					productEdit.input( '_wcmmq_min_qty' )
				).toHaveValue( '4' );
				await expect(
					productEdit.input( '_wcmmq_max_qty' )
				).toHaveValue( '9' );
				await expect( productEdit.input( '_wcmmq_step' ) ).toHaveValue(
					'1'
				);
			} );
		}
	} );

	test.fixme( 'administrator keeps the limit fields hidden but saved after unticking Override Global', async () => {
		// Given a product saved with Override Global ticked, a minimum of 2 and a maximum of 8
		// When I untick Override Global and click Update
		// Then Override Global is unticked and the fields are hidden
		// And the global limits apply to the product
	} );

	test( 'administrator excludes a product from all Min/Max rules', async ( {
		api,
		productEdit,
	} ) => {
		// Given a simple product with no exclusion
		// When I tick Exclude Min/Max Rule and click Update
		// Then after the page reloads, Exclude Min/Max Rule is still ticked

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

	test.fixme( 'administrator re-includes an excluded product', async () => {
		// Given a product with Exclude Min/Max Rule ticked
		// When I untick it and click Update
		// Then after the page reloads, the box is unticked
	} );

	test.fixme( 'administrator saves a zero minimum and maximum as no restriction', async () => {
		// Given Override Global is ticked
		// When I enter 0 for the minimum and the maximum and click Update
		// Then the fields hold 0 and the product has no limit
	} );

	test.fixme( 'administrator is refused a maximum lower than the minimum (T004)', async ( {
		api,
		productEdit,
	} ) => {
		// Given a product saved with a minimum of 3 and a maximum of 8
		// When I enter a minimum of 5 and a maximum of 2 and click Update
		// Then I see a message on the maximum field
		// And the saved values stay 3 and 8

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

	test.fixme( 'administrator is refused a negative maximum (T004)', async () => {
		// Given Override Global is ticked
		// When I enter a maximum of -3 and click Update
		// Then I see a message on the maximum field
		// And -3 is not saved
	} );

	test.fixme( 'administrator is told when a step does not divide the maximum (T004)', async () => {
		// Given Override Global is ticked
		// When I enter a maximum of 10 and a step of 3 and click Update
		// Then I see a message that the step will be ignored
	} );

	test.fixme( 'administrator saves a decimal minimum', async () => {
		// Given Override Global is ticked
		// When I enter a minimum of 0.5 and click Update
		// Then the field holds 0.5 after the reload
	} );
} );

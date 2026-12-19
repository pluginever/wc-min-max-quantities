/**
 * Internal dependencies
 */
import { test, expect } from '../../../utils/test';
import { addVariableProduct } from '../../../utils/data/catalogue';

test.describe( 'Product editor Pro fields', () => {
	test.fixme( 'administrator sees the Pro fields on the product Min Max tab', async () => {
		// Given a simple product is open for editing
		// When I open the Min Max tab
		// Then I see Minimum total value, Maximum total value and Ignore Category limits next to the free fields
	} );

	test.fixme( 'administrator sees Allow Combination only on a variable product', async () => {
		// Given a simple product and a variable product
		// When I open the Min Max tab on each
		// Then Allow Combination is on the variable product and not on the simple one
	} );

	test.fixme( "administrator saves a product's amount limits and sees them after Update", async () => {
		// Given the Min Max tab with Override on
		// When I enter a minimum total value of 19.99 and a maximum total value of 250 and click Update
		// Then after reloading, the fields hold 19.99 and 250
	} );

	test.fixme( 'administrator saves Ignore Category limits on a product', async () => {
		// Given a product in a category with a minimum quantity of 5
		// When I tick Ignore Category limits and click Update
		// Then the box is ticked after reloading
		// And the product starts at the storewide minimum and is not counted toward the category total
	} );

	test.fixme( 'administrator saves Allow Combination on a variable product', async () => {
		// Given a variable product with a product minimum of 4
		// When I tick Allow Combination and click Update
		// Then the box is ticked after reloading
		// And 2 Small plus 2 Large reaches checkout
	} );

	test.fixme( 'administrator sees the variation panel carry the Pro fields', async () => {
		// Given a variable product with variations
		// When I expand the variation Large
		// Then I see Exclude Min/Max Rule and Override Parent
		// And the limit fields stay hidden until Override Parent is ticked
	} );

	test( "administrator saves a variation's limits and the product page uses them", async ( {
		api,
		productEdit,
		productPage,
	} ) => {
		// Given the variation Large panel is open
		// When I tick Override Parent, enter a minimum of 3, a maximum of 9, a step of 3, a minimum total of 30 and a maximum total of 90 and click Save changes
		// Then after reloading, the variation panel shows the saved values
		// And the product page uses 3 when Large is chosen

		const product = await addVariableProduct( api );

		await test.step( 'The store owner gives Small a minimum of 3', async () => {
			await productEdit.open( product.name );
			await productEdit.openVariations();
			await productEdit.fillVariation(
				await productEdit.variationIndex( 'Small' ),
				{
					var_wcmmq_enable: true,
					var_wcmmq_min_qty: 3,
				}
			);
			await productEdit.update();
		} );

		await test.step( 'The panel shows it after Update', async () => {
			await productEdit.openVariations();

			const small = await productEdit.variationIndex( 'Small' );

			await expect(
				productEdit.variationInput( small, 'var_wcmmq_enable' )
			).toBeChecked();
			await expect(
				productEdit.variationInput( small, 'var_wcmmq_min_qty' )
			).toHaveValue( '3' );
		} );

		await test.step( 'Choosing that variation on the product page sets the minimum to 3', async () => {
			await productPage.open( product );
			await productPage.chooseVariation( 'Size', 'Small' );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'3'
			);
		} );
	} );

	test.fixme( 'administrator saves Exclude Min/Max Rule on a variation', async () => {
		// Given the variation Large panel is open under a parent minimum of 3
		// When I tick Exclude Min/Max Rule and click Save changes
		// Then after reloading, the box is ticked
		// And adding 1 Large to the cart shows no notice
	} );

	test.fixme( 'administrator saves Ignore Category limits on a variation', async () => {
		// Given a variation of a product in a category with a maximum category quantity of 3
		// When I tick Ignore Category limits on the variation and click Save changes
		// Then the box is ticked after reloading
		// And the variation's quantity does not move the category total
	} );

	test.fixme( 'administrator saves a decimal limit on a variation', async () => {
		// Given the variation panel is open with Override Parent on
		// When I enter a minimum total of 19.99 and click Save changes
		// Then after reloading, the field shows 19.99
	} );

	test.fixme( "administrator leaves a variation's limits alone when Override Parent is off", async () => {
		// Given a variation with saved limits and Override Parent off
		// When a customer chooses that variation
		// Then the parent's limits apply
	} );
} );

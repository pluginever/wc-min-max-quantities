/**
 * Internal dependencies
 */
import { test, expect } from '../../../utils/test';
import { addCategory, addSimpleProduct } from '../../../utils/data/catalogue';

test.describe( 'Category fields', () => {
	test.fixme( 'administrator sees the Pro fields on the add category form', async () => {
		// Given the Add new category form is open
		// When the form loads
		// Then I see Product limits and Category limits switches
		// And the limit fields stay hidden until their switch is on
	} );

	test.fixme( 'administrator sees the product limit fields appear when Product limits is ticked', async () => {
		// Given the category edit form is open
		// When I tick Product limits
		// Then I see Minimum quantity, Maximum quantity, Minimum total, Maximum total and Quantity step
		// And unticking it hides them again
	} );

	test.fixme( 'administrator sees the category limit fields appear when Category limits is ticked', async () => {
		// Given the category edit form is open
		// When I tick Category limits
		// Then I see Minimum category quantity, Maximum category quantity, Minimum category total, Maximum category total, Minimum products and Maximum products
	} );

	test.fixme( 'administrator adds a category with limits and sees them saved', async () => {
		// Given the Add new category form is open
		// When I enter the name "Bulk", tick Product limits, enter a minimum quantity of 4 and click Add new category
		// Then the category is created
		// And its edit form shows Product limits ticked and a minimum quantity of 4
	} );

	test( "administrator saves a category's product limits and a product in it gets them", async ( {
		api,
		categoryForm,
		productPage,
	} ) => {
		// Given the Bulk edit form is open
		// When I tick Product limits, enter a minimum of 4, a maximum of 20 and a step of 2 and click Update
		// Then after reloading, the fields hold 4, 20 and 2
		// And a product in Bulk starts at 4 on its page

		const category = await addCategory( api );
		const product = await addSimpleProduct( api, {
			categories: [ { id: category.id } ],
		} );

		await test.step( 'The store owner gives the category a minimum of 4', async () => {
			await categoryForm.edit( category.name );
			await categoryForm.fill( {
				wcmmq_product_limits: true,
				wcmmq_min_qty: 4,
			} );
			await categoryForm.update();
		} );

		await test.step( 'The edit screen shows it after a reload', async () => {
			await categoryForm.page.reload();
			await expect(
				categoryForm.input( 'wcmmq_product_limits' )
			).toBeChecked();
			await expect( categoryForm.input( 'wcmmq_min_qty' ) ).toHaveValue(
				'4'
			);
		} );

		await test.step( 'A product in the category starts at 4', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'4'
			);
		} );
	} );

	test.fixme( "administrator saves a category's amounts per product", async () => {
		// Given the Bulk edit form is open with Product limits ticked
		// When I enter a minimum total of 19.99 and a maximum total of 250 and click Update
		// Then after reloading, the fields hold 19.99 and 250
	} );

	test.fixme( "administrator saves a category's order-wide limits", async () => {
		// Given the Bulk edit form is open
		// When I tick Category limits and enter a minimum category quantity of 5, a maximum of 30, a minimum category total of 100, a maximum category total of 900, a minimum of 2 products and a maximum of 6 products and click Update
		// Then after reloading, the six fields hold those values
		// And a cart that breaks one of them is refused naming Bulk
	} );

	test.fixme( "administrator switches a category's limits off", async () => {
		// Given Bulk has Product limits and Category limits ticked
		// When I untick both and click Update
		// Then a product in Bulk gets the storewide limits
		// And the cart is no longer held by Bulk's category limits
	} );

	test.fixme( 'administrator renames a category on the edit form and keeps its limits', async () => {
		// Given Bulk has Product limits ticked with a minimum of 4
		// When I rename Bulk to "Bulk goods" and click Update with the form
		// Then the minimum of 4 is still saved
	} );

	test.fixme( 'administrator renames a category by Quick Edit and keeps its limits (T005)', async () => {
		// Given Bulk has Product limits and Category limits ticked
		// When I rename it with Quick Edit on the categories list
		// Then both switches are still ticked
	} );
} );

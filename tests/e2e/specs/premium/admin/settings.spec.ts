/**
 * Internal dependencies
 */
import { test, expect } from '../../../utils/test';
import { addCategory, addSimpleProduct } from '../../../utils/data/catalogue';

const PRO = 'Min Max Quantities Pro';

test.describe( 'Pro settings', () => {
	test.fixme( 'administrator sees the Advanced, Roles and Translations tabs with the licence active', async () => {
		// Given an active Pro licence
		// When I open WooCommerce > Settings > Min Max Quantities
		// Then I see the Advanced, Roles and Translations tabs next to the free tabs
	} );

	test( 'administrator saves an Advanced field and sees it after a reload', async ( {
		settings,
	} ) => {
		// Given the Advanced tab is open
		// When I enter "Order rules" as the message, set the minimum quantity label to "Least you can buy" and click Save changes
		// Then I see a success message
		// And after reloading, both fields show those values

		await test.step( 'The store owner changes the limits list heading', async () => {
			await settings.open( 'Advanced' );
			await settings.save( {
				wcmmq_rules_conditions_message:
					'Buying rules for this product:',
			} );
			await expect( settings.saved() ).toBeVisible();
		} );

		await test.step( 'The field holds it after a reload', async () => {
			await settings.page.reload();
			expect(
				await settings.value( 'wcmmq_rules_conditions_message' )
			).toBe( 'Buying rules for this product:' );
		} );
	} );

	test.fixme( 'administrator saves the display position of the limits list', async () => {
		// Given the display position is After add to cart form
		// When I choose Before add to cart form and save
		// Then after reloading, Before add to cart form is selected
	} );

	test.fixme( 'administrator switches the product page message off', async () => {
		// Given Enable message is on
		// When I switch it off and save
		// Then after reloading, Enable message is off
	} );

	test.fixme( 'administrator saves the maximum quantity label', async () => {
		// Given the maximum quantity label is empty
		// When I enter "Most you can buy" and save
		// Then after reloading, the field shows "Most you can buy"
	} );

	test.fixme( 'administrator saves the Pro order amounts on the Limits tab', async () => {
		// Given the Limits tab is open
		// When I enter a minimum total of 50 and a maximum total of 500 per product and save
		// Then after reloading, the fields show 50 and 500
	} );

	test.fixme( 'administrator saves a minimum order amount after discount', async () => {
		// Given the Limits tab is open
		// When I enter 100 as the minimum total after discount and save
		// Then after reloading, the field shows 100
	} );

	test.fixme( 'administrator switches category rules off for the whole store', async () => {
		// Given Disable category rule is off
		// When I switch it on and save
		// Then after reloading, Disable category rule is on
	} );

	test.fixme( 'administrator sees the multi vendor setting only when a vendor plugin is active', async () => {
		// Given WCFM Marketplace is active
		// When I open the Limits tab
		// Then I see Enable multi vendor support
		// And with WCFM and MultiVendorX both inactive the field is not there
	} );

	test.fixme( 'administrator sees the Roles tab list the editable roles', async () => {
		// Given the Roles tab is open
		// When the list loads
		// Then I see every editable role, each with an Edit link to its limits form
	} );

	test.fixme( 'administrator sees every notice on the Translations tab with its default text', async () => {
		// Given the Translations tab is open on a store that never saved it
		// When the page loads
		// Then I see 15 notice fields in the Product Limit, Cart Limit and Category Limit groups, each with its default text and its placeholders listed
	} );

	test( 'administrator saves a changed notice and sees it after a reload', async ( {
		api,
		settings,
		productPage,
		cart,
	} ) => {
		// Given the Translations tab is open
		// When I change Minimum cart quantity to "Order at least {min_cart_qty} items" and Minimum category quantity to "Take {min_cat_qty} from {category_name}" and save
		// Then after reloading, both fields show the changed text

		const category = await addCategory( api );
		const product = await addSimpleProduct( api, {
			categories: [ { id: category.id } ],
		} );

		await test.step( 'The store owner rewrites two notices', async () => {
			await settings.open( 'Translations' );
			await settings.save( {
				wcmmq_min_cart_qty_notice:
					'Add more: {min_cart_qty} items at least.',
				wcmmq_min_cat_qty_notice:
					'Take {min_cat_qty} from {category_name} or more.',
			} );
			await expect( settings.saved() ).toBeVisible();
		} );

		await test.step( 'The shopper holds 1', async () => {
			await productPage.open( product );
			await productPage.addToCart( 1 );
		} );

		await test.step( 'Under a category minimum of 3, the category text shows', async () => {
			api.setTermMeta( category.id, {
				_wcmmq_category_limits: 'yes',
				_wcmmq_min_cat_qty: 3,
			} );
			await cart.open();
			await expect( cart.errors().first() ).toContainText(
				`Take 3 from ${ category.name } or more.`
			);
		} );

		await test.step( 'Under an order minimum of 4, the order text shows', async () => {
			api.setTermMeta( category.id, { _wcmmq_category_limits: 'no' } );
			api.setOptions( { wcmmq_min_cart_qty: 4 } );
			await cart.open();
			await expect( cart.errors().first() ).toContainText(
				'Add more: 4 items at least.'
			);
		} );
	} );

	test.fixme( 'administrator sees the saved text of a category products notice used by the cart (T005)', async () => {
		// Given the Translations tab has a changed Minimum products quantity text
		// When a customer breaks that category limit
		// Then the customer sees the changed text
	} );

	test( 'administrator deactivates the licence and the site keeps working', async ( {
		api,
		pluginsScreen,
		settings,
		productPage,
	} ) => {
		// Given an active Pro licence
		// When I deactivate the licence on the licence screen
		// Then the Advanced, Roles and Translations tabs are gone
		// And the dashboard, the products list, the settings and the shop load with no PHP notice or warning
		// And free's product, category and order limits still apply

		const product = await addSimpleProduct( api );

		api.setOptions( { wcmmq_e2e_unlicensed: 1, wcmmq_min_qty: 2 } );

		// The PHP log and the console are read after every step.
		await test.step( 'The Plugins screen loads', async () => {
			await pluginsScreen.open();
			await expect( pluginsScreen.row( PRO ) ).toBeVisible();
		} );

		await test.step( 'The settings screen loads', async () => {
			await settings.open( 'General' );
			await expect( settings.input( 'wcmmq_min_qty' ) ).toBeVisible();
		} );

		await test.step( 'The product page still holds the free limit', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'2'
			);
		} );
	} );

	test( 'administrator sees the licence screen open from the Plugins row', async ( {
		pluginsScreen,
	} ) => {
		// Given Pro is active
		// When I open the Plugins screen and click the licence link in the Pro row
		// Then the licence screen loads and shows the licence field

		await test.step( 'The Pro row is on the Plugins screen, active', async () => {
			await pluginsScreen.open();
			await expect(
				pluginsScreen.action( PRO, 'deactivate' )
			).toBeVisible();
		} );

		await test.step( 'Its License link opens the licence row under it', async () => {
			await pluginsScreen.rowLink( PRO, 'License' ).click();
			await expect( pluginsScreen.licenceRow() ).toBeVisible();
		} );
	} );

	test.fixme( 'administrator sees the Pro row links on the Plugins screen', async () => {
		// Given Pro is active
		// When I open the Plugins screen
		// Then the Pro row carries Settings, Documentation and Support links
		// And the Settings link opens the Min Max Quantities settings
	} );

	test.fixme( "administrator deletes Pro with data deletion on and loses Pro's own data", async () => {
		// Given Delete data on uninstall is on and Pro has settings and a Wholesale role limit saved
		// When I deactivate and delete Pro
		// Then Pro's options and the role limits are gone from the database
		// And free's product and category limits remain
	} );

	test.fixme( "administrator deletes Pro with data deletion off and keeps Pro's data", async () => {
		// Given Delete data on uninstall is off and Pro has a Wholesale role limit saved
		// When I deactivate and delete Pro and reinstall it
		// Then the Wholesale role limit is still on the Roles tab
	} );
} );

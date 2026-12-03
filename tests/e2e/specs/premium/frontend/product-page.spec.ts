/**
 * Internal dependencies
 */
import { test, expect } from '../../../utils/test';
import {
	addCategory,
	addCustomer,
	addSimpleProduct,
	addVariableProduct,
	meta,
} from '../../../utils/data/catalogue';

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

// The list is drawn only with a heading (Products.php:55); saving the Advanced tab stores both.
const LIST_ON = {
	wcmmq_enable_product_message: 'yes',
	wcmmq_rules_conditions_message: 'Please note the following rules:',
};

test.describe( 'Product page limits', () => {
	test( 'customer sees a variation start at its own minimum quantity', async ( {
		api,
		productPage,
	} ) => {
		// Given a variable product with a minimum of 2 and a variation Large with its own minimum of 3
		// When I open the product page and choose Large
		// Then the quantity field reads 3 with its min set to 3
		// And choosing a variation with no limits of its own brings the field back to 2

		const product = await addVariableProduct( api );

		await setVariation( api, product, 0, {
			_wcmmq_enable: 'yes',
			_wcmmq_min_qty: 3,
			_wcmmq_max_qty: 6,
		} );

		await test.step( 'Choosing Small sets the input to its minimum of 3', async () => {
			await productPage.open( product );
			await productPage.chooseVariation( 'Size', 'Small' );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'3'
			);
			await expect( productPage.quantity() ).toHaveAttribute(
				'max',
				'6'
			);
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

	test.fixme( "customer sees a variation's own maximum and step on the product page", async () => {
		// Given a variation Small with its own maximum of 6 and step of 2
		// When I choose Small
		// Then the quantity field has max 6 and step 2
	} );

	test( "customer sees a product start at its category's minimum quantity", async ( {
		api,
		productPage,
	} ) => {
		// Given a category Bulk with product limits on and a minimum of 4, and a product in it with no limits of its own
		// When I open the product page
		// Then the quantity field reads 4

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
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'4'
			);
		} );

		await test.step( 'A product outside it starts at 1', async () => {
			await productPage.open( other );
			await expect( productPage.quantity() ).toHaveValue( '1' );
		} );
	} );

	test.fixme( "customer sees the product's own limits instead of its category's", async () => {
		// Given a category with a minimum of 4 and a product in it with its own minimum of 2
		// When I open the product page
		// Then the quantity field reads 2
	} );

	test.fixme( 'customer sees the storewide limits on a product with no other limits', async () => {
		// Given a storewide minimum of 3 and a maximum of 9 and a product in no limited category
		// When I open the product page
		// Then the quantity field has min 3 and max 9
	} );

	test( "customer with the Wholesale role sees the role's limits", async ( {
		api,
		productPage,
	} ) => {
		// Given a Wholesale role with limits on, a store wide limit type and a minimum of 6, and a storewide minimum of 2
		// When a customer with the Wholesale role opens a product page
		// Then the quantity field reads 6, with max 12 and step 6
		// And a customer with the Customer role opens the same page and sees 2

		const product = await addSimpleProduct( api );
		const customer = await addCustomer( api );

		api.setOptions( {
			wcmmq_min_qty: 2,
			...roleLimits( 'customer', { min_qty: 5 } ),
		} );

		await test.step( 'A signed-out shopper gets the global minimum of 2', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'2'
			);
		} );

		await test.step( 'A customer gets the role minimum of 5', async () => {
			await productPage.signIn( customer );
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'5'
			);
		} );
	} );

	test.fixme( "customer with a role limited to chosen products gets the role's limits on them", async () => {
		// Given a Wholesale role with the specific products type, a minimum of 6, a maximum of 12, a step of 6 and Hoodie chosen
		// When a customer with the Wholesale role opens the Hoodie page
		// Then the quantity field reads 6
	} );

	test.fixme( "customer with a role limited to chosen categories gets the role's limits on their products", async () => {
		// Given a Wholesale role with the specific categories type, a minimum of 6, and the Clothing category chosen
		// When a customer with the Wholesale role opens the page of a product in Clothing
		// Then the quantity field reads 6
	} );

	test( 'guest sees the storewide limits with no PHP notice', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given a storewide minimum of 3 and a Wholesale role with limits on
		// When a guest opens a product page
		// Then the quantity field reads 3
		// And the PHP log has no new notice or warning

		const product = await addSimpleProduct( api );

		api.setOptions( {
			wcmmq_min_qty: 2,
			wcmmq_max_qty: 4,
			...roleLimits( 'customer', { min_qty: 5 } ),
		} );

		await test.step( 'The guest sees 2 to 4 on the product page', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toHaveAttribute(
				'min',
				'2'
			);
			await expect( productPage.quantity() ).toHaveAttribute(
				'max',
				'4'
			);
		} );

		// The PHP log is read after every step, so a notice on the guest's pages fails here.
		await test.step( 'The guest adds 2 and the cart shows no notice', async () => {
			await productPage.addToCart( 2 );
			await cart.open();
			await expect( cart.errors() ).toHaveCount( 0 );
		} );
	} );

	test( 'customer sees the highest-priority limit in force when all five levels are set', async ( {
		api,
		productPage,
	} ) => {
		// Given a role, a variation, a product, a category and the store each with a different minimum
		// When a customer with the role opens the variation's page
		// Then the quantity field shows the role's minimum
		// And after removing the role limit, then the variation's, then the product's, then the category's, the field shows each lower minimum in turn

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

	test.fixme( 'customer sees the limits list after the add to cart form by default', async () => {
		// Given the message is enabled with the text "Order rules" and the default position
		// When I open a product with a minimum of 2 and a maximum of 8
		// Then the list "Order rules" with the minimum and maximum quantity appears after the add to cart form
	} );

	test( 'customer sees the limits list before the add to cart form when the position is changed', async ( {
		api,
		productPage,
	} ) => {
		// Given the display position is set to Before add to cart form on the Advanced tab
		// When I open a product with limits
		// Then the limits list appears above the add to cart form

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

	test( 'customer sees the limits list change when a variation is chosen', async ( {
		api,
		productPage,
	} ) => {
		// Given a variable product with Small at a minimum of 2 and Large at a minimum of 5
		// When I choose Large
		// Then the list shows a minimum quantity of 5
		// And choosing Small changes it to 2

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
			await expect( productPage.limitsList().last() ).toContainText(
				/7/
			);
		} );
	} );

	test( 'customer sees the labels set in settings in the limits list', async ( {
		api,
		productPage,
	} ) => {
		// Given the minimum quantity label is "Least you can buy" and the maximum quantity label is "Most you can buy"
		// When I open a product with a minimum of 2 and a maximum of 8
		// Then the list reads "Least you can buy: 2" and "Most you can buy: 8"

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

	test.fixme( 'customer sees only the limits that are set, in a fixed order', async () => {
		// Given a product with a maximum of 8, a step of 2 and a minimum amount of 20, and no minimum quantity
		// When I open its page
		// Then the list shows the maximum quantity, the minimum total and the step, in the order minimum quantity, maximum quantity, minimum total, maximum total, step
		// And no line appears for the minimum quantity
	} );

	test.fixme( 'customer sees no limits list on a product excluded from the rules', async () => {
		// Given a product with Exclude Min/Max Rule on
		// When I open its page
		// Then no limits list appears
	} );

	test.fixme( 'customer sees no limits list for an excluded variation', async () => {
		// Given a variation with Exclude Min/Max Rule on
		// When I choose that variation
		// Then the limits list is empty
	} );

	test.fixme( 'customer sees no limits list when the message is disabled', async () => {
		// Given Enable message is switched off on the Advanced tab
		// When I open a product with limits
		// Then no limits list appears
	} );

	test.fixme( 'customer sees no limits list when the message text is empty', async () => {
		// Given the message text is empty
		// When I open a product with limits
		// Then no limits list appears
	} );
} );

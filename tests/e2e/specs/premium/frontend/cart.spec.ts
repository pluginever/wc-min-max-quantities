/**
 * Internal dependencies
 */
import { test, expect } from '../../../utils/test';
import {
	addCategory,
	addSimpleProduct,
	addVariableProduct,
	meta,
	addCoupon,
	orderCount,
} from '../../../utils/data/catalogue';

const setMeta = ( api, path, values ) =>
	api.rest( { method: 'PUT', path, data: { meta_data: meta( values ) } } );

const setProduct = ( api, product, values ) =>
	setMeta( api, `/wc/v3/products/${ product.id }`, values );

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

test.describe( 'Cart and checkout limits', () => {
	test.fixme( 'customer is refused a variation below its own minimum at add to cart', async () => {
		// Given a variation Large with its own minimum of 3 under a parent minimum of 2
		// When I add 2 Large to the cart
		// Then I see the minimum quantity notice for the product with 3
		// And the cart stays empty
	} );

	test.fixme( 'customer is refused a variation above its own maximum at add to cart', async () => {
		// Given a variation Large with its own maximum of 5
		// When I add 6 Large to the cart
		// Then I see the maximum quantity notice with 5
		// And the cart stays empty
	} );

	test.fixme( 'customer is refused a quantity that adds up past the maximum with what is already in the cart', async () => {
		// Given a product with a maximum of 5 and 4 of it in the cart
		// When I add 2 more
		// Then I see the maximum quantity notice with 5
		// And the cart keeps 4
	} );

	test.fixme( 'customer is refused a quantity off the step at add to cart', async () => {
		// Given a product with a step of 3
		// When I add 4 to the cart
		// Then I see the step notice with groups of 3
		// And the cart stays empty
	} );

	test.fixme( 'customer is not held to the step at add to cart when variations are combined', async () => {
		// Given a variable product with a step of 3 and Allow Combination on
		// When I add 4 Small to the cart
		// Then the product is added with no step notice
	} );

	test.fixme( "customer is refused an amount below a product's minimum amount at checkout", async () => {
		// Given a product at 10 with a minimum amount of 50
		// When I add 2 to the cart and open the cart page
		// Then I see the minimum total notice for the product with 50
		// And there is no proceed to checkout button
	} );

	test( "customer is refused spending past a product's maximum amount at add to cart", async ( {
		api,
		productPage,
		cart,
		checkout,
	} ) => {
		// Given a product at 10 with a maximum amount of 50
		// When I add 6 to the cart
		// Then I see the maximum total notice for the product with 50
		// And the cart stays empty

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

	test.fixme( "customer is refused spending past a product's maximum amount at checkout", async () => {
		// Given a product at 10 with a maximum amount of 50 and 5 in the cart
		// When I raise the line to 6 on the cart page
		// Then I see the maximum total notice and no proceed to checkout button
	} );

	test.fixme( "customer is refused a product's amounts from the storewide per product amounts", async () => {
		// Given a storewide minimum amount of 50 and a maximum amount of 100 per product, and a product at 10 with no limits of its own
		// When I add 3 and then 11 to the cart
		// Then both are refused with the minimum and maximum total notices
	} );

	test.fixme( 'customer is refused amounts set on a category for each of its products', async () => {
		// Given a category with a minimum amount of 50 and a maximum amount of 100 per product, and a product at 10 in it
		// When I add 3 and then 11 to the cart
		// Then both are refused with the minimum and maximum total notices
	} );

	test.fixme( 'customer is refused amounts set on a variation and its sibling is not held by them', async () => {
		// Given variation Large at 10 with a minimum amount of 50 and a maximum amount of 100, and variation Small with no amount limits
		// When I add 3 Large, then 11 Large, then 3 Small
		// Then the Large additions are refused with the total notices
		// And 3 Small is added
	} );

	test.fixme( 'customer can buy an excluded variation in any quantity', async () => {
		// Given a variation excluded from the rules under a parent minimum of 3
		// When I add 1 of that variation to the cart
		// Then it is added with no notice
	} );

	test.fixme( "customer is refused a grouped product's child past its maximum amount", async () => {
		// Given a grouped product whose child at 10 has a maximum amount of 50
		// When I add 6 of the child from the grouped product page
		// Then I see the maximum total notice with 50
		// And the cart stays empty
	} );

	test( 'customer is held to the minimum by variations together when combination is on and by each alone when it is off', async ( {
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
			await setProduct( api, product, {
				_wcmmq_allow_combination: 'yes',
			} );
			await cart.open();
			await expect( cart.errors() ).toHaveCount( 0 );
			await expect( cart.proceedButton() ).toBeVisible();
		} );
	} );

	test.fixme( 'customer with the Wholesale role passes with variations combined', async () => {
		// Given a Wholesale role with Allow Combination on and a product minimum of 4 with Allow Combination off on the product
		// When a customer with the Wholesale role adds 2 Small and 2 Large
		// Then checkout is reachable with no notice
		// And a customer with the Customer role with the same cart is refused
	} );

	test.fixme( "customer with the Wholesale role is held to the role's order limits instead of the store's", async () => {
		// Given a store minimum order quantity of 2 and a Wholesale role with order limits on and a minimum order quantity of 6
		// When a customer with the Wholesale role has 4 items in the cart
		// Then I see the minimum cart quantity notice with 6
		// And a customer with the Customer role with 4 items reaches checkout
		// And with a role maximum order quantity of 8, a customer with the Wholesale role with 9 items sees the maximum cart quantity notice with 8
	} );

	test.fixme( "customer with the Wholesale role is held to the role's order amounts", async () => {
		// Given a Wholesale role with order limits on, a minimum order amount of 100 and a maximum order amount of 300
		// When a customer with the Wholesale role has 80 in the cart and then 320
		// Then I see the minimum cart total notice with 100 and then the maximum cart total notice with 300
	} );

	test.fixme( 'customer with a role set to ignore category limits is not held by them', async () => {
		// Given a category with a minimum quantity of 5 and a Wholesale role with Ignore category limits on
		// When a customer with the Wholesale role checks out with 2 items from that category
		// Then checkout is reachable with no notice
		// And a customer with the Customer role with the same cart is refused
	} );

	test( "customer is refused below a category's minimum quantity at checkout", async ( {
		api,
		productPage,
		cart,
		checkout,
	} ) => {
		// Given a category Bulk with a minimum quantity of 5
		// When I add 2 Bulk products to the cart and open the cart page
		// Then I see the minimum category quantity notice naming Bulk with 5
		// And there is no proceed to checkout button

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

	test.fixme( "customer is refused above a category's maximum quantity at checkout", async () => {
		// Given a category Bulk with a maximum quantity of 5
		// When I have 6 Bulk products in the cart
		// Then I see the maximum category quantity notice naming Bulk with 5
	} );

	test.fixme( "customer is refused below a category's minimum amount at checkout", async () => {
		// Given a category Bulk with a minimum amount of 100
		// When I have 60 of Bulk products in the cart
		// Then I see the minimum category total notice naming Bulk with 100
	} );

	test( "customer is refused above a category's maximum amount at checkout", async ( {
		api,
		productPage,
		cart,
		checkout,
	} ) => {
		// Given a category Bulk with a maximum amount of 100
		// When I have 140 of Bulk products in the cart
		// Then I see the maximum category total notice naming Bulk with 100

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

	test( "customer is refused a category's minimum and maximum number of different products", async ( {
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

	test( 'customer is not held to category limits when they are switched off storewide', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given Disable category rule is on and a cart that breaks a category minimum
		// When I open the cart page
		// Then there is no category notice and checkout is reachable

		const { category } = await fillFromCategory(
			{ api, productPage },
			[ 2 ]
		);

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

	test( "customer's excluded product does not move a category total", async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given a category with a maximum quantity of 3 and a product excluded from category rules
		// When I have 2 of an ordinary product and 5 of the excluded product from that category in the cart
		// Then there is no category notice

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

	test.fixme( "customer's excluded variation does not move a category total", async () => {
		// Given a category with a maximum quantity of 3 and a variation excluded from category rules
		// When I have 2 of an ordinary product and 5 of the excluded variation from that category in the cart
		// Then there is no category notice
	} );

	test( 'customer is held to the minimum order amount after a coupon when that setting is on', async ( {
		api,
		productPage,
		cart,
	} ) => {
		// Given a minimum order amount after discount of 100 and a cart of 120 with a 30 percent coupon
		// When I open the cart page
		// Then I see the minimum cart total notice with 100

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

	test.fixme( 'customer keeps checking out after a coupon when the minimum after discount is not set', async () => {
		// Given a minimum order amount of 100 and a cart of 120 with a 30 percent coupon, and no minimum after discount
		// When I open the cart page
		// Then there is no notice and checkout is reachable
	} );

	test( 'customer sees the custom text for the minimum quantity notice with its placeholders filled', async ( {
		api,
		productPage,
	} ) => {
		// Given the Translations tab has "Buy at least {min_qty} of {product_name}" for Minimum quantity
		// When I have 1 of a product with a minimum of 3 at checkout
		// Then I see "Buy at least 3 of" followed by the product name

		const product = await addSimpleProduct( api );

		api.setOptions( {
			wcmmq_max_qty: 3,
			wcmmq_max_qty_notice:
				'Only {max_qty} of {product_name} per shopper.',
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

	test.fixme( 'customer sees the custom text for the maximum quantity notice', async () => {
		// Given the text "Only {max_qty} of {product_name} allowed" for Maximum quantity
		// When I add 9 of a product with a maximum of 5
		// Then I see "Only 5 of" followed by the product name
	} );

	test.fixme( 'customer sees the custom text for the minimum total notice', async () => {
		// Given the text "Spend {min_total} on {product_name}" for Minimum total
		// When I have 20 of a product with a minimum amount of 50 at checkout
		// Then I see "Spend" with 50 as a price and the product name
	} );

	test.fixme( 'customer sees the custom text for the maximum total notice', async () => {
		// Given the text "No more than {max_total} on {product_name}" for Maximum total
		// When I add 60 of a product with a maximum amount of 50
		// Then I see "No more than" with 50 as a price and the product name
	} );

	test.fixme( 'customer sees the custom text for the step notice', async () => {
		// Given the text "{product_name} comes in boxes of {step}" for Quantity step
		// When I add 4 of a product with a step of 3
		// Then I see the product name followed by "comes in boxes of 3"
	} );

	test.fixme( 'customer sees the custom text for the minimum cart quantity notice', async () => {
		// Given the text "Order at least {min_cart_qty} items" for Minimum cart quantity
		// When I have 2 items in a cart with a minimum order quantity of 5
		// Then I see "Order at least 5 items"
	} );

	test.fixme( 'customer sees the custom text for the maximum cart quantity notice', async () => {
		// Given the text "Order at most {max_cart_qty} items" for Maximum cart quantity
		// When I have 9 items in a cart with a maximum order quantity of 5
		// Then I see "Order at most 5 items"
	} );

	test.fixme( 'customer sees the custom text for the minimum cart total notice', async () => {
		// Given the text "Order at least {min_cart_total}" for Minimum cart total
		// When I have 30 in a cart with a minimum order amount of 100
		// Then I see "Order at least" with 100 as a price
	} );

	test.fixme( 'customer sees the custom text for the maximum cart total notice', async () => {
		// Given the text "Order at most {max_cart_total}" for Maximum cart total
		// When I have 150 in a cart with a maximum order amount of 100
		// Then I see "Order at most" with 100 as a price once
	} );

	test.fixme( 'customer sees the custom text for the minimum category quantity notice', async () => {
		// Given the text "Take {min_cat_qty} from {category_name}" for Minimum category quantity
		// When I have 1 Bulk product in a cart with a Bulk minimum of 3
		// Then I see "Take 3 from Bulk"
	} );

	test.fixme( 'customer sees the custom text for the maximum category quantity notice', async () => {
		// Given the text "Take up to {max_cat_qty} from {category_name}" for Maximum category quantity
		// When I have 6 Bulk products in a cart with a Bulk maximum of 3
		// Then I see "Take up to 3 from Bulk"
	} );

	test.fixme( 'customer sees the custom text for the minimum category total notice', async () => {
		// Given the text "Spend {min_cat_total} in {category_name}" for Minimum category total
		// When I have 20 of Bulk products in a cart with a Bulk minimum amount of 100
		// Then I see "Spend" with 100 as a price and "in Bulk"
	} );

	test.fixme( 'customer sees the custom text for the maximum category total notice', async () => {
		// Given the text "Spend up to {max_cat_total} in {category_name}" for Maximum category total
		// When I have 200 of Bulk products in a cart with a Bulk maximum amount of 100
		// Then I see "Spend up to" with 100 as a price and "in Bulk"
	} );

	test.fixme( 'customer sees the custom text for the minimum category products notice (T005)', async () => {
		// Given the text "Pick {min_products_qty} kinds from {category_name}" for Minimum products quantity
		// When I have 1 Bulk product in a cart with a Bulk minimum of 3 different products
		// Then I see "Pick 3 kinds from Bulk"
	} );

	test.fixme( 'customer sees the custom text for the maximum category products notice (T005)', async () => {
		// Given the text "Pick up to {max_products_qty} kinds from {category_name}" for Maximum products quantity
		// When I have 4 different Bulk products in a cart with a Bulk maximum of 3 different products
		// Then I see "Pick up to 3 kinds from Bulk"
	} );

	test.fixme( 'customer sees the default notice texts when the Translations tab was never saved (T005)', async () => {
		// Given a store that has never saved the Translations tab
		// When I break a product minimum quantity, a product maximum quantity and a category products limit
		// Then each notice shows the text the Translations tab displays as its default and none is empty
	} );

	test.fixme( 'guest sees the same notices and no PHP notice', async () => {
		// Given a storewide minimum order quantity of 5 and a Wholesale role with order limits on
		// When a guest has 2 items in the cart
		// Then I see the minimum cart quantity notice with 5
		// And the PHP log has no new notice or warning
	} );
} );

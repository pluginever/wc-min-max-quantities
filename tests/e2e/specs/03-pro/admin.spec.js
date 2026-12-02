/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const {
	addCategory,
	addCustomer,
	addSimpleProduct,
	addVariableProduct,
} = require( '../../support/data/catalogue' );

const PRO = 'Min Max Quantities Pro';

test( 'J64 | Deactivating the licence leaves the site without errors @pro', async ( {
	api,
	pluginsScreen,
	settings,
	productPage,
} ) => {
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
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '2' );
	} );
} );

test( 'J69 | The role limits form saves a role, and a customer with that role gets its limit @pro', async ( {
	api,
	roleLimits,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );
	const customer = await addCustomer( api );

	api.keepOptions( [ 'wcmmq_role_limits' ] );

	await test.step( 'The store owner gives Customer a storewide minimum of 5', async () => {
		await roleLimits.edit( 'Customer' );
		await roleLimits.input( 'wcmmq_enable_limits' ).setChecked( true );
		await roleLimits
			.input( 'wcmmq_limit_type' )
			.selectOption( 'store_wide' );
		await roleLimits.input( 'wcmmq_min_qty' ).fill( '5' );
		await roleLimits.submit();
	} );

	await test.step( 'The form shows the saved values after a reload', async () => {
		await roleLimits.page.reload();
		await expect( roleLimits.input( 'wcmmq_enable_limits' ) ).toBeChecked();
		await expect( roleLimits.input( 'wcmmq_min_qty' ) ).toHaveValue( '5' );
	} );

	await test.step( 'A customer gets 5 on the product page', async () => {
		await productPage.signIn( customer );
		await productPage.open( product );
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '5' );
	} );
} );

test( 'J70 | The category edit form saves a limit, and a product in the category gets it @pro', async ( {
	api,
	categoryForm,
	productPage,
} ) => {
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
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '4' );
	} );
} );

test( "J71 | The variation panel saves a variation's limit, and the product page uses it @pro", async ( {
	api,
	productEdit,
	productPage,
} ) => {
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
		await expect( productPage.quantity() ).toHaveAttribute( 'min', '3' );
	} );
} );

test( 'J72 | A changed order notice and a changed category notice on the Translations tab are the texts the shopper sees @pro', async ( {
	api,
	settings,
	productPage,
	cart,
} ) => {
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

test( 'J74 | The Advanced tab opens, and one Pro field on it saves and shows after a reload @pro', async ( {
	settings,
} ) => {
	await test.step( 'The store owner changes the limits list heading', async () => {
		await settings.open( 'Advanced' );
		await settings.save( {
			wcmmq_rules_conditions_message: 'Buying rules for this product:',
		} );
		await expect( settings.saved() ).toBeVisible();
	} );

	await test.step( 'The field holds it after a reload', async () => {
		await settings.page.reload();
		expect( await settings.value( 'wcmmq_rules_conditions_message' ) ).toBe(
			'Buying rules for this product:'
		);
	} );
} );

test( 'J75 | The Pro row on the Plugins screen has its links and the licence screen opens @pro', async ( {
	pluginsScreen,
} ) => {
	await test.step( 'The Pro row is on the Plugins screen, active', async () => {
		await pluginsScreen.open();
		await expect( pluginsScreen.action( PRO, 'deactivate' ) ).toBeVisible();
	} );

	await test.step( 'Its License link opens the licence row under it', async () => {
		await pluginsScreen.rowLink( PRO, 'License' ).click();
		await expect( pluginsScreen.licenceRow() ).toBeVisible();
	} );
} );

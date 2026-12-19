/**
 * What a storefront test sells to, added through the WooCommerce REST API and each handed to cleanup.
 *
 * The catalogue is the store's, not the plugin's: making it on WooCommerce's own screens would test WooCommerce. The
 * plugin's own fields are still set on its screens by the test.
 */

const PRODUCTS = '/wc/v3/products';
let count = 0;

// Each run and each record gets its own name, so a rerun never meets what an earlier one left.
const unique = ( name ) => `${ name } ${ Date.now() }-${ ++count }`;

/**
 * Turns a map of meta keys into WooCommerce meta_data.
 *
 * @since 2.5.0
 * @param {Object} values The values by meta key.
 * @return {Object[]} The meta_data list.
 */
const meta = ( values ) =>
	Object.entries( values ).map( ( [ key, value ] ) => ( { key, value } ) );

/**
 * Adds a simple, virtual, in-stock product.
 *
 * @since 2.5.0
 * @param {Object} api          The api fixture.
 * @param {Object} values       What differs from the default.
 * @param {string} values.name  The name; a unique suffix is added.
 * @param {string} values.price The regular price.
 * @param {Object} values.extra Any other WooCommerce product field.
 * @return {Promise<Object>} The product, with its name and permalink.
 */
const addSimpleProduct = (
	api,
	{ name = 'Tea', price = '10.00', ...extra } = {}
) =>
	api.create( PRODUCTS, {
		name: unique( name ),
		type: 'simple',
		regular_price: price,
		virtual: true,
		...extra,
	} );

/**
 * Adds a variable product with two variations, Small and Large, of the attribute Size.
 *
 * @since 2.5.0
 * @param {Object}   api           The api fixture.
 * @param {Object}   values        What differs from the default.
 * @param {string}   values.name   The name; a unique suffix is added.
 * @param {string[]} values.prices The price of Small and of Large.
 * @return {Promise<Object>} The product, with its variations' ids in variationIds.
 */
const addVariableProduct = async (
	api,
	{ name = 'Shirt', prices = [ '10.00', '20.00' ] } = {}
) => {
	const product = await api.create( PRODUCTS, {
		name: unique( name ),
		type: 'variable',
		attributes: [
			{
				name: 'Size',
				variation: true,
				visible: true,
				options: [ 'Small', 'Large' ],
			},
		],
	} );
	const variationIds = [];

	for ( const [ index, option ] of [ 'Small', 'Large' ].entries() ) {
		const { id } = await api.rest( {
			method: 'POST',
			path: `${ PRODUCTS }/${ product.id }/variations`,
			data: {
				regular_price: prices[ index ],
				virtual: true,
				attributes: [ { name: 'Size', option } ],
			},
		} );

		variationIds.push( id );
	}

	return { ...product, variationIds };
};

/**
 * Adds a grouped product of the given children.
 *
 * @since 2.5.0
 * @param {Object}   api         The api fixture.
 * @param {Object[]} children    The child products.
 * @param {Object}   values      What differs from the default.
 * @param {string}   values.name The name; a unique suffix is added.
 * @return {Promise<Object>} The grouped product.
 */
const addGroupedProduct = ( api, children, { name = 'Set' } = {} ) =>
	api.create( PRODUCTS, {
		name: unique( name ),
		type: 'grouped',
		grouped_products: children.map( ( { id } ) => id ),
	} );

/**
 * Adds a product category.
 *
 * @since 2.5.0
 * @param {Object} api         The api fixture.
 * @param {Object} values      What differs from the default.
 * @param {string} values.name The name; a unique suffix is added.
 * @return {Promise<Object>} The category.
 */
const addCategory = ( api, { name = 'Drinks' } = {} ) =>
	api.create( `${ PRODUCTS }/categories`, { name: unique( name ) } );

/**
 * Adds a customer with a role and a password, so a test can sign in as them.
 *
 * @since 2.5.0
 * @param {Object} api         The api fixture.
 * @param {Object} values      What differs from the default.
 * @param {string} values.role The WordPress role.
 * @return {Promise<Object>} The customer, with username and password.
 */
const addCustomer = async ( api, { role = 'customer' } = {} ) => {
	const username = unique( 'shopper' ).replace( /\W+/g, '_' ).toLowerCase();
	const password = 'Shopper#pass1';
	const customer = await api.create( '/wc/v3/customers', {
		username,
		password,
		email: `${ username }@example.com`,
		first_name: 'Sam',
		last_name: 'Shopper',
	} );

	if ( 'customer' !== role ) {
		await api.rest( {
			method: 'POST',
			path: `/wp/v2/users/${ customer.id }`,
			data: { roles: [ role ] },
		} );
	}

	return { ...customer, username, password, role };
};

/**
 * Adds a fixed-cart coupon.
 *
 * @since 2.5.0
 * @param {Object} api           The api fixture.
 * @param {Object} values        What differs from the default.
 * @param {string} values.amount The discount.
 * @return {Promise<Object>} The coupon, with its code.
 */
const addCoupon = ( api, { amount = '5.00' } = {} ) =>
	api.create( '/wc/v3/coupons', {
		code: unique( 'save' ).replace( /\W+/g, '' ).toLowerCase(),
		discount_type: 'fixed_cart',
		amount,
	} );

/**
 * How many orders the store holds, of any status.
 *
 * @since 2.5.0
 * @param {Object} api The api fixture.
 * @return {Promise<number>} The count.
 */
const orderCount = async ( api ) =>
	(
		await api.rest( {
			path: '/wc/v3/orders',
			params: { per_page: 100, status: 'any' },
		} )
	).length;

// The guest who checks out in every storefront journey.
const GUEST = {
	email: 'guest@example.com',
	firstName: 'Gale',
	lastName: 'Guest',
	address: '1 Main Street',
	city: 'San Francisco',
	state: 'California',
	postcode: '94110',
};

module.exports = {
	GUEST,
	addCategory,
	addCoupon,
	addCustomer,
	addGroupedProduct,
	addSimpleProduct,
	addVariableProduct,
	meta,
	orderCount,
};

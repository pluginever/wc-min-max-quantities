/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const { flushRedis, redis, wp } = require( '../../support/cli' );
const { addSimpleProduct } = require( '../../support/data/catalogue' );

test( "A shopper's page is served through the Redis object cache", async ( {
	api,
	request,
	productPage,
} ) => {
	const product = await addSimpleProduct( api );
	let before;

	await test.step( 'Redis reports the cache connected', async () => {
		expect( wp( 'redis', 'status' ) ).toMatch( /Status: Connected/ );
	} );

	await test.step( 'A web request runs on the Redis drop-in', async () => {
		const response = await request.get( '/wp-json/wcmmq-e2e/v1/cache' );

		expect( await response.json() ).toEqual( {
			external: true,
			connected: true,
		} );
	} );

	await test.step( 'Redis starts empty', async () => {
		flushRedis();
		before = Number( redis( 'dbsize' ) );
	} );

	await test.step( 'The shopper opens the product page', async () => {
		await productPage.open( product );
		await expect( productPage.quantity() ).toBeVisible();
	} );

	await test.step( 'The page load wrote keys to Redis', async () => {
		expect( Number( redis( 'dbsize' ) ) ).toBeGreaterThan( before );
	} );
} );

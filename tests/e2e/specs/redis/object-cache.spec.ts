/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import { flushRedis, redis, wp } from '../../utils/cli';
import { addSimpleProduct } from '../../utils/data/catalogue';

test.describe( 'Object cache', () => {
	test( "customer's product page is served through the Redis object cache", async ( {
		api,
		request,
		productPage,
	} ) => {
		// Given the site runs on the Redis object cache
		// When a customer opens a product page
		// Then the page load writes keys to Redis

		const product = await addSimpleProduct( api );
		let before = 0;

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

		await test.step( 'The customer opens the product page', async () => {
			await productPage.open( product );
			await expect( productPage.quantity() ).toBeVisible();
		} );

		await test.step( 'The page load wrote keys to Redis', async () => {
			expect( Number( redis( 'dbsize' ) ) ).toBeGreaterThan( before );
		} );
	} );
} );

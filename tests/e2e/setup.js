/**
 * Internal dependencies
 */
const { test: setup, expect } = require( './utils/test' );
const { sharedFile, wp } = require( './utils/cli' );

setup(
	'No Redis drop-in from an interrupted run is left setup:site;',
	async ( { api } ) => {
		api.clearStaleRedis();

		expect(
			wp(
				'eval',
				"echo file_exists( WP_CONTENT_DIR . '/object-cache.php' ) ? 'yes' : 'no';"
			)
		).toBe( 'no' );
	}
);

setup(
	'PHP writes to the log the watch reads setup:site;',
	async ( { siteWatch } ) => {
		const log = sharedFile( 'debug.log' );

		// PHP creates the log only on its first error, and on Linux a host-made mount may not let it write.
		wp(
			'eval',
			'wp_mkdir_p( dirname( WP_DEBUG_LOG ) ); touch( WP_DEBUG_LOG ); chmod( WP_DEBUG_LOG, 0666 ); error_log( "PHP Notice:  wcmmq-e2e canary" );'
		);

		expect(
			log.read(),
			'The PHP log does not receive errors, so the watch would be blind'
		).toContain( 'wcmmq-e2e canary' );
		siteWatch.skipLog();
	}
);

setup( 'The site has what the suite needs setup:site;', async ( { api } ) => {
	const plugins = await api.plugins();
	const status = ( folder ) =>
		plugins.find( ( { plugin } ) => plugin.startsWith( `${ folder }/` ) )
			?.status;

	expect( status( 'woocommerce' ) ).toBe( 'active' );
	expect( status( 'wc-min-max-quantities' ) ).toBe( 'active' );
} );

setup( 'The store sells to a guest with no shipping setup:site;', async () => {
	// A new store shows visitors a coming-soon page, and a store with no shipping zone refuses the checkout.
	wp( 'option', 'update', 'woocommerce_coming_soon', 'no' );
	wp( 'option', 'update', 'woocommerce_ship_to_countries', 'disabled' );
	wp(
		'option',
		'update',
		'woocommerce_cheque_settings',
		'{"enabled":"yes","title":"Check payments"}',
		'--format=json'
	);
	wp( 'option', 'update', 'woocommerce_enable_guest_checkout', 'yes' );
	// A new store sends the admin to WooCommerce's setup wizard instead of the screen asked for.
	wp(
		'option',
		'update',
		'woocommerce_onboarding_profile',
		'{"skipped":true}',
		'--format=json'
	);
	// The page objects open /shop/, /cart/ and /checkout/.
	wp( 'rewrite', 'structure', '/%postname%/', '--hard' );
} );

setup(
	'Remember Pro, the theme and the pages setup:site;',
	async ( { api } ) => {
		await api.rememberSite();
	}
);

setup( 'Pro is off setup:free;', async ( { api }, testInfo ) => {
	api.enterState( testInfo.project.name );
	await api.setPro( false );

	expect( await api.isProActive() ).toBe( false );
} );

setup( 'Pro is on setup:pro;', async ( { api }, testInfo ) => {
	const installed = ( await api.plugins() ).some( ( { plugin } ) =>
		plugin.startsWith( 'wc-min-max-quantities-pro/' )
	);

	expect(
		installed,
		'Pro is not on the site. Add it in .wp-env.test.override.json: { "plugins": [ "https://downloads.wordpress.org/plugin/woocommerce.zip", ".", "../wc-min-max-quantities-pro" ] }, then npm run wp-env:test start'
	).toBe( true );
	api.enterState( testInfo.project.name );
	await api.setPro( true );

	expect( await api.isProActive() ).toBe( true );
} );

setup(
	'Storefront with the shortcode cart and checkout setup:classic;',
	async ( { api } ) => {
		api.setStorefront( 'classic' );

		expect( wp( 'option', 'get', 'stylesheet' ) ).toBe( 'storefront' );
	}
);

setup(
	'Twenty Twenty-Five with the block cart and checkout setup:blocks;',
	async ( { api } ) => {
		api.setStorefront( 'blocks' );

		expect( wp( 'option', 'get', 'stylesheet' ) ).toBe(
			'twentytwentyfive'
		);
	}
);

setup(
	'A persistent object cache serves the site setup:redis;',
	async ( { api } ) => {
		await api.useRedis();

		expect( wp( 'redis', 'status' ) ).toMatch( /Status: Connected/ );
	}
);

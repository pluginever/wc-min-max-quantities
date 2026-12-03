/**
 * External dependencies
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );

/**
 * Internal dependencies
 */
const { REDIS, docker, siteNetwork, wp } = require( './cli' );

const PRO = 'wc-min-max-quantities-pro/wc-min-max-quantities-pro';
const SITE_FILE = path.join( process.env.WP_ARTIFACTS_PATH, 'site.json' );

const readSite = () =>
	fs.existsSync( SITE_FILE )
		? JSON.parse( fs.readFileSync( SITE_FILE, 'utf8' ) )
		: null;

const writeSite = ( site ) => {
	fs.mkdirSync( path.dirname( SITE_FILE ), { recursive: true } );
	fs.writeFileSync( SITE_FILE, JSON.stringify( site ) );
};

/**
 * Seeds the catalogue, sets the site's state and cleans up after a test.
 *
 * @since 2.5.0
 */
class Api {
	created = [];
	users = [];
	options = {};

	/**
	 * Creates the client.
	 *
	 * @since 2.5.0
	 * @param {Object} requestUtils The requestUtils fixture.
	 */
	constructor( requestUtils ) {
		this.requestUtils = requestUtils;
	}

	/**
	 * Calls the REST API as the admin.
	 *
	 * @since 2.5.0
	 * @param {Object} request The request, as requestUtils.rest takes it.
	 * @return {Promise<Object>} The response.
	 */
	rest( request ) {
		return this.requestUtils.rest( request );
	}

	/**
	 * Creates a record over a WooCommerce route that cleanup removes.
	 *
	 * @since 2.5.0
	 * @param {string} route The collection, as /wc/v3/products.
	 * @param {Object} data  The record.
	 * @return {Promise<Object>} The saved record.
	 */
	async create( route, data ) {
		const record = await this.rest( { method: 'POST', path: route, data } );

		this.adopt( route, record.id );

		return record;
	}

	/**
	 * Hands a record made on screen to cleanup.
	 *
	 * @since 2.5.0
	 * @param {string} route The collection, as /wc/v3/orders.
	 * @param {number} id    The record's id.
	 */
	adopt( route, id ) {
		this.created.unshift( `${ route }/${ id }` );
	}

	/**
	 * Hands a WordPress user made on screen to cleanup.
	 *
	 * @since 2.5.0
	 * @param {number} id The user's id.
	 */
	adoptUser( id ) {
		this.users.push( id );
	}

	/**
	 * Marks options the test changes on screen, for cleanup to put back.
	 *
	 * @since 2.5.0
	 * @param {string[]} keys The options.
	 */
	keepOptions( keys ) {
		keys.forEach( ( key ) => {
			if ( ! ( key in this.options ) ) {
				try {
					this.options[ key ] = wp(
						'option',
						'get',
						key,
						'--format=json'
					);
				} catch {
					this.options[ key ] = null;
				}
			}
		} );
	}

	/**
	 * Sets options as the store owner would on the settings screen, for a journey that is not about that screen;
	 * cleanup puts each back.
	 *
	 * @since 2.5.0
	 * @param {Object} values The values by option name.
	 */
	setOptions( values ) {
		this.keepOptions( Object.keys( values ) );
		Object.entries( values ).forEach( ( [ key, value ] ) =>
			'object' === typeof value
				? wp(
						'option',
						'update',
						key,
						JSON.stringify( value ),
						'--format=json'
					)
				: wp( 'option', 'update', key, String( value ) )
		);
	}

	/**
	 * Sets a category's limits as Pro's category form stores them; they go when cleanup deletes the category.
	 *
	 * @since 2.5.0
	 * @param {number} id     The category's id.
	 * @param {Object} values The values by meta key.
	 */
	setTermMeta( id, values ) {
		Object.entries( values ).forEach( ( [ key, value ] ) =>
			wp( 'term', 'meta', 'update', String( id ), key, String( value ) )
		);
	}

	/**
	 * Puts back the kept options, removes the seeded records, newest first, and fails at the end with all that stayed.
	 *
	 * @since 2.5.0
	 */
	async cleanup() {
		const failures = new Map();

		for ( const [ key, value ] of Object.entries( this.options ) ) {
			try {
				if ( null === value ) {
					wp( 'option', 'delete', key );
				} else {
					wp( 'option', 'update', key, value, '--format=json' );
				}
			} catch ( { message } ) {
				failures.set( `option ${ key }`, message );
			}
		}

		for ( const record of this.created ) {
			try {
				await this.rest( {
					method: 'DELETE',
					path: record,
					params: { force: true },
				} );
			} catch ( { message, data } ) {
				if ( 404 !== data?.status ) {
					failures.set( record, message );
				}
			}
		}

		for ( const id of this.users ) {
			await this.rest( {
				method: 'DELETE',
				path: `/wp/v2/users/${ id }`,
				params: { force: true, reassign: 1 },
			} );
		}

		if ( failures.size ) {
			const lines = [ ...failures ].map(
				( [ record, message ] ) => `${ record }: ${ message }`
			);

			throw new Error(
				`Cleanup left records on the site:\n${ lines.join( '\n' ) }`
			);
		}
	}

	/**
	 * Lists the installed plugins.
	 *
	 * @since 2.5.0
	 * @return {Promise<Object[]>} The plugins.
	 */
	plugins() {
		return this.rest( { path: '/wp/v2/plugins' } );
	}

	/**
	 * Turns an installed plugin on or off.
	 *
	 * @since 2.5.0
	 * @param {string}  plugin The plugin, as folder/main-file without .php.
	 * @param {boolean} active Whether it should be active.
	 */
	async setPlugin( plugin, active ) {
		await this.rest( {
			method: 'PUT',
			path: `/wp/v2/plugins/${ plugin }`,
			data: { status: active ? 'active' : 'inactive' },
		} );
	}

	/**
	 * Whether Min Max Quantities Pro is active.
	 *
	 * @since 2.5.0
	 * @return {Promise<boolean>} Whether Pro is active.
	 */
	async isProActive() {
		const plugins = await this.plugins();

		return plugins.some(
			( { plugin, status } ) => PRO === plugin && 'active' === status
		);
	}

	/**
	 * Turns Min Max Quantities Pro on or off.
	 *
	 * @since 2.5.0
	 * @param {boolean} active Whether Pro should be active.
	 */
	async setPro( active ) {
		if ( active !== ( await this.isProActive() ) ) {
			await this.setPlugin( PRO, active );
		}
	}

	/**
	 * The ids of the store's cart and checkout pages.
	 *
	 * @since 2.5.0
	 * @return {Object} The page ids.
	 */
	storePages() {
		return {
			cart: wp( 'option', 'get', 'woocommerce_cart_page_id' ),
			checkout: wp( 'option', 'get', 'woocommerce_checkout_page_id' ),
		};
	}

	/**
	 * Gives the store one storefront: classic is Storefront with the shortcode cart and checkout, blocks is Twenty
	 * Twenty-Five with the block cart and checkout.
	 *
	 * @since 2.5.0
	 * @param {string} storefront classic or blocks.
	 */
	setStorefront( storefront ) {
		const { cart, checkout } = this.storePages();
		const classic = 'classic' === storefront;

		wp( 'theme', 'activate', classic ? 'storefront' : 'twentytwentyfive' );

		for ( const [ id, page ] of [
			[ cart, 'cart' ],
			[ checkout, 'checkout' ],
		] ) {
			// A block with no inner blocks renders nothing, so the blocks storefront takes the markup WooCommerce installs.
			const content = classic
				? `<!-- wp:shortcode -->[woocommerce_${ page }]<!-- /wp:shortcode -->`
				: wp(
						'eval',
						`$m = new ReflectionMethod( 'WC_Install', 'get_${ page }_block_content' ); $m->setAccessible( true ); echo $m->invoke( null );`
					);

			wp( 'post', 'update', id, `--post_content=${ content }` );
		}
	}

	/**
	 * Saves the site's Pro, theme and store pages, unless an interrupted run already did.
	 *
	 * @since 2.5.0
	 */
	async rememberSite() {
		if ( readSite() ) {
			return;
		}

		const { cart, checkout } = this.storePages();
		const content = ( id ) =>
			wp( 'post', 'get', id, '--field=post_content' );

		writeSite( {
			pro: await this.isProActive(),
			theme: wp( 'option', 'get', 'stylesheet' ),
			pages: {
				[ cart ]: content( cart ),
				[ checkout ]: content( checkout ),
			},
		} );
	}

	/**
	 * Claims the run for one state; a second state in the same run fails.
	 *
	 * @since 2.5.0
	 * @param {string} state The setup project's name.
	 */
	enterState( state ) {
		const site = readSite();

		if ( site.state && site.state !== state ) {
			throw new Error(
				`This run already set ${ site.state }. Run one state per command, as --project "free:*" or "pro-blocks:*".`
			);
		}

		writeSite( { ...site, state } );
	}

	/**
	 * Turns on the plugins only one area needs, which the run turns off again at the end.
	 *
	 * @since 2.5.0
	 * @param {string[]} plugins The plugins, as folder/main-file without .php.
	 */
	async activateAreaPlugins( plugins ) {
		const site = readSite();

		writeSite( {
			...site,
			areaPlugins: [ ...( site.areaPlugins ?? [] ), ...plugins ],
		} );

		for ( const plugin of plugins ) {
			await this.setPlugin( plugin, true );
		}
	}

	/**
	 * Puts the Redis object cache drop-in in place, which the run takes out again at the end.
	 *
	 * @since 2.5.0
	 */
	async useRedis() {
		writeSite( { ...readSite(), redis: true } );

		if ( ! docker( 'ps', '-q', `--filter=name=^${ REDIS }$` ) ) {
			docker(
				'run',
				'-d',
				'--rm',
				`--name=${ REDIS }`,
				`--network=${ siteNetwork() }`,
				'redis:7-alpine'
			);
		}

		await this.activateAreaPlugins( [ 'redis-cache/redis-cache' ] );
		wp( 'redis', 'enable', '--force' );
	}

	/**
	 * Takes out a Redis drop-in and container an interrupted run left, before they skew this run.
	 *
	 * @since 2.5.0
	 */
	clearStaleRedis() {
		// Only redis-cache's own drop-in, so a site's real object cache is never touched.
		wp(
			'eval',
			"$f = WP_CONTENT_DIR . '/object-cache.php'; if ( file_exists( $f ) && false !== strpos( file_get_contents( $f ), 'Redis Object Cache' ) ) { unlink( $f ); }"
		);
		docker( 'rm', '-f', REDIS );

		const site = readSite();

		if ( site?.redis ) {
			writeSite( { ...site, redis: false } );
		}
	}

	/**
	 * Puts Pro, the theme and the store pages back as rememberSite found them.
	 *
	 * @since 2.5.0
	 */
	async restoreSite() {
		const site = readSite();

		if ( ! site ) {
			return;
		}

		if ( site.redis ) {
			this.clearStaleRedis();
		}

		for ( const plugin of site.areaPlugins ?? [] ) {
			await this.setPlugin( plugin, false );
		}

		await this.setPro( site.pro );
		wp( 'theme', 'activate', site.theme );

		for ( const [ id, content ] of Object.entries( site.pages ) ) {
			wp( 'post', 'update', id, `--post_content=${ content }` );
		}

		fs.rmSync( SITE_FILE );
	}
}

module.exports = { Api };

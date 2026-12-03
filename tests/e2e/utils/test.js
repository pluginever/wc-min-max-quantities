/**
 * External dependencies
 */
const fs = require( 'node:fs' );
const path = require( 'node:path' );

/**
 * WordPress dependencies
 */
const {
	test: base,
	expect,
} = require( '@wordpress/e2e-test-utils-playwright' );

/**
 * Internal dependencies
 */
const { Api } = require( './api' );
const IGNORED_ERRORS = require( './ignored-errors' );
const { CategoryForm } = require( './pages/admin/category-form' );
const { PluginsScreen } = require( './pages/admin/plugins-screen' );
const { ProductEdit } = require( './pages/admin/product-edit' );
const { RoleLimits } = require( './pages/admin/role-limits' );
const { Settings } = require( './pages/admin/settings' );
const { Cart } = require( './pages/public/cart' );
const { Checkout } = require( './pages/public/checkout' );
const { MiniCart } = require( './pages/public/mini-cart' );
const { ProductPage } = require( './pages/public/product-page' );
const { ShopPage } = require( './pages/public/shop-page' );

// .wp-env.test.json writes the PHP log into the suite's artifacts folder, where the test reads it.
const PHP_LOG =
	process.env.WP_PHP_LOG ||
	path.resolve( __dirname, '../artifacts/debug.log' );
const PHP_ERROR =
	/PHP (Fatal error|Parse error|Recoverable|Warning|Notice|Deprecated)|WordPress database error/;

const readPhpLog = () => {
	try {
		return fs.readFileSync( PHP_LOG );
	} catch ( { code, message } ) {
		// Before PHP's first error there is no log; setup:site's canary fails the run if PHP cannot write one.
		if ( 'ENOENT' === code ) {
			return Buffer.alloc( 0 );
		}

		throw new Error(
			`The PHP log cannot be read, so PHP errors would go unseen. Turn on WP_DEBUG_LOG and check ${ PHP_LOG }: ${ message }`
		);
	}
};

const pageOf = ( request ) =>
	( request.isNavigationRequest() ? request : request.frame() ).url();

/**
 * Collects what goes wrong on the site during one test, across all its pages.
 *
 * @since 2.5.0
 */
class SiteWatch {
	problems = [];
	refusals = [];
	context = null;
	logOffset = readPhpLog().length;

	/**
	 * Watches every page of a browser context.
	 *
	 * @since 2.5.0
	 * @param {Object} context The browser context.
	 */
	watch = ( context ) => {
		this.context = context;

		context.on( 'console', ( message ) => {
			if ( [ 'error', 'warning' ].includes( message.type() ) ) {
				this.record(
					`console ${ message.type() }`,
					message.page()?.url(),
					message.text()
				);
			}
		} );
		context.on( 'weberror', ( webError ) =>
			this.record(
				'page error',
				webError.page()?.url(),
				webError.error().message
			)
		);
		context.on( 'requestfailed', ( request ) =>
			this.record(
				'failed request',
				pageOf( request ),
				`${ request.method() } ${ request.url() } ${
					request.failure()?.errorText
				}`
			)
		);
		context.on( 'response', ( response ) => {
			if ( response.status() >= 400 && ! this.isRefusal( response ) ) {
				this.record(
					'failed request',
					pageOf( response.request() ),
					`${ response.status() } ${ response
						.request()
						.method() } ${ response.url() }`
				);
			}
		} );
	};

	/**
	 * Declares one refused response the test expects.
	 *
	 * @since 2.5.0
	 * @param {number} status The status of the response.
	 * @param {string} url    Part of its address.
	 */
	expectRefusal( status, url ) {
		this.refusals.push( { status, url } );
	}

	/**
	 * Whether a response is a declared refusal, which it uses up.
	 *
	 * @since 2.5.0
	 * @param {Object} response The response.
	 * @return {boolean} Whether the test expected it.
	 */
	isRefusal( response ) {
		const index = this.refusals.findIndex(
			( { status, url } ) =>
				status === response.status() && response.url().includes( url )
		);

		if ( -1 === index ) {
			return false;
		}

		this.refusals.splice( index, 1 );

		return true;
	}

	/**
	 * Records a problem unless the ignore list covers it.
	 *
	 * @since 2.5.0
	 * @param {string} kind    What went wrong.
	 * @param {string} page    The page it happened on.
	 * @param {string} message The message.
	 */
	record( kind, page, message ) {
		const problem = `${ kind } on ${ page ?? 'no page' }: ${ message }`;

		if ( ! IGNORED_ERRORS.some( ( { match } ) => match.test( problem ) ) ) {
			this.problems.push( problem );
		}
	}

	/**
	 * Takes every problem seen since the last look.
	 *
	 * @since 2.5.0
	 * @return {string[]} The problems.
	 */
	collect() {
		const log = readPhpLog();
		const page = this.context?.pages().at( -1 )?.url();

		log.subarray( this.logOffset )
			.toString()
			.split( '\n' )
			.filter( ( line ) => PHP_ERROR.test( line ) )
			.forEach( ( line ) => this.record( 'PHP error', page, line ) );

		this.logOffset = log.length;

		return this.problems.splice( 0 );
	}

	/**
	 * Steps past the log's current end, after a line the test wrote on purpose.
	 *
	 * @since 2.5.0
	 */
	skipLog() {
		this.logOffset = readPhpLog().length;
	}

	/**
	 * Fails with every problem seen since the last look.
	 *
	 * @since 2.5.0
	 * @param {string} where How far the test got.
	 * @param {Error}  cause What the step threw, if it threw.
	 */
	check( where, cause ) {
		const problems = this.collect();

		if ( problems.length ) {
			throw new Error(
				`Site errors at ${ where }:\n${ problems.join( '\n' ) }`,
				{ cause }
			);
		}
	}

	/**
	 * Fails on anything left at the end of the test, a declared refusal that never came included.
	 *
	 * @since 2.5.0
	 */
	finish() {
		this.refusals.forEach( ( { status, url } ) =>
			this.problems.push(
				`expected refusal never came: ${ status } ${ url }`
			)
		);
		this.check( 'the end of the test' );
	}
}

const asFixture =
	( Page ) =>
	async ( { page, admin }, use ) =>
		use( new Page( { page, admin } ) );

// A shopper's screen is the signed-out page every storefront fixture of one test shares.
const asShopper =
	( Page ) =>
	async ( { visitorPage }, use ) =>
		use( new Page( { page: visitorPage } ) );

let current;

const test = base.extend( {
	siteWatch: [
		async ( { browser }, use ) => {
			current = new SiteWatch();
			browser.on( 'context', current.watch );

			await use( current );

			browser.off( 'context', current.watch );
			// Last to tear down, so a PHP line from the test or its cleanup is read now and named with this test.
			current.finish();
		},
		{ auto: true },
	],
	api: async ( { requestUtils }, use ) => {
		const api = new Api( requestUtils );

		await use( api );
		await api.cleanup();
	},
	visitorPage: async ( { browser }, use ) => {
		const context = await browser.newContext( {
			storageState: { cookies: [], origins: [] },
		} );

		await use( await context.newPage() );
		await context.close();
	},
	cart: asShopper( Cart ),
	checkout: asShopper( Checkout ),
	miniCart: asShopper( MiniCart ),
	productPage: asShopper( ProductPage ),
	shopPage: asShopper( ShopPage ),
	categoryForm: asFixture( CategoryForm ),
	pluginsScreen: asFixture( PluginsScreen ),
	productEdit: asFixture( ProductEdit ),
	roleLimits: asFixture( RoleLimits ),
	settings: async ( { page, admin, api }, use ) => {
		const settings = new Settings( { page, admin } );

		settings.api = api;

		await use( settings );
	},
} );

const step = test.step;

test.step = ( title, body, options ) =>
	step(
		title,
		async ( info ) => {
			const where = `step "${ title }"`;
			let result;

			try {
				result = await body( info );
			} catch ( error ) {
				current.check( where, error );
				throw error;
			}

			// Soft, so one site error still fails the test without hiding what later steps would find.
			expect
				.soft( current.collect(), `Site errors at ${ where }` )
				.toEqual( [] );

			return result;
		},
		options
	);

module.exports = { test, expect };

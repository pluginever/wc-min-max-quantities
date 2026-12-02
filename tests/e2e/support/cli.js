/**
 * External dependencies
 */
const { execFileSync } = require( 'node:child_process' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

const PLUGIN = path.resolve( __dirname, '../../..' );
const SITE = path.resolve( PLUGIN, '../../..' );
const FOLDER = path.join( PLUGIN, 'tests/e2e/artifacts' );
// wp-env mounts the plugin here, so a file the test writes is reachable from its command line.
const CONTAINER = '/var/www/html/wp-content/plugins/wc-min-max-quantities';

const onWpEnv = () =>
	'localhost' ===
	new URL( process.env.WP_BASE_URL ?? 'http://localhost' ).hostname;

/**
 * Runs a WP-CLI command on the site under test, as a person at its terminal would.
 *
 * @since 2.5.0
 * @param {...string} args The command and its arguments, as option get wcmmq_min_qty.
 * @return {string} What the command printed.
 */
const wp = ( ...args ) => {
	if ( onWpEnv() ) {
		return execFileSync(
			'npx',
			[
				'wp-env',
				'--config=.wp-env.test.json',
				'run',
				'cli',
				'--',
				'wp',
				...args,
			],
			{
				cwd: PLUGIN,
				encoding: 'utf8',
				stdio: [ 'ignore', 'pipe', 'pipe' ],
			}
		).trim();
	}

	return execFileSync( 'wp', [ ...args, `--path=${ SITE }` ], {
		encoding: 'utf8',
	} ).trim();
};

/**
 * A file in the plugin's artifacts folder, where the test and the command line both reach it.
 *
 * @since 2.5.0
 * @param {string} name The file's name.
 * @return {Object} Its path as the command line sees it, and read, write and remove.
 */
const sharedFile = ( name ) => {
	const local = path.join( FOLDER, name );

	fs.mkdirSync( FOLDER, { recursive: true } );

	return {
		site: onWpEnv()
			? `${ CONTAINER }/tests/e2e/artifacts/${ name }`
			: local,
		write: ( content ) => fs.writeFileSync( local, content ),
		read: () => fs.readFileSync( local, 'utf8' ),
		remove: () => fs.rmSync( local, { force: true } ),
	};
};

/**
 * Runs a Docker command on the machine that hosts the site under test.
 *
 * @since 2.5.0
 * @param {...string} args The command and its arguments.
 * @return {string} What the command printed.
 */
const docker = ( ...args ) =>
	execFileSync( 'docker', args, {
		encoding: 'utf8',
		stdio: [ 'ignore', 'pipe', 'pipe' ],
	} ).trim();

/**
 * The Docker network of the wp-env site under test, which a service it needs joins.
 *
 * @since 2.5.0
 * @return {string} The network's name.
 */
const siteNetwork = () => {
	const { port } = new URL( process.env.WP_BASE_URL );

	return docker(
		'ps',
		`--filter=publish=${ port }`,
		'--format={{.Networks}}'
	).split( ',' )[ 0 ];
};

const REDIS = 'wcmmq-e2e-redis';

/**
 * Runs redis-cli in the redis area's container, as flushall or get <key>.
 *
 * @since 2.5.0
 * @param {...string} args The command and its arguments.
 * @return {string} What redis-cli printed.
 */
const redis = ( ...args ) => docker( 'exec', REDIS, 'redis-cli', ...args );

/**
 * Empties Redis, so what a page then caches can be counted and read.
 *
 * @since 2.5.0
 */
const flushRedis = () => redis( 'flushall' );

/**
 * Reads one key from Redis, as redis-cache names it: <prefix><group>:<key>.
 *
 * @since 2.5.0
 * @param {string} key The full key.
 * @return {string} Its value, empty when the key is not set.
 */
const redisKey = ( key ) => redis( 'get', key );

module.exports = {
	REDIS,
	docker,
	flushRedis,
	redis,
	redisKey,
	sharedFile,
	siteNetwork,
	wp,
};

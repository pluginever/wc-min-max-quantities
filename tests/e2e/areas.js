// A storefront state is a tier and a storefront: classic is Storefront with the shortcode cart and checkout, blocks is
// Twenty Twenty-Five with the block cart, checkout and mini-cart.
const STATES = {
	free: { setup: /setup:free;|setup:classic;/, skip: /@pro\b/ },
	pro: { setup: /setup:pro;|setup:classic;/, skip: /@free-only\b/ },
	'free-blocks': { setup: /setup:free;|setup:blocks;/, skip: /@pro\b/ },
	'pro-blocks': {
		setup: /setup:pro;|setup:blocks;/,
		skip: /@free-only\b/,
	},
	redis: {
		setup: /setup:pro;|setup:classic;|setup:redis;/,
		skip: /@free-only\b/,
	},
};

const BOTH = [ 'free', 'pro' ];
const STOREFRONTS = [ 'free', 'pro', 'free-blocks', 'pro-blocks' ];

const AREAS = {
	frontend: STOREFRONTS,
	admin: BOTH,
	premium: [ 'pro' ],
	redis: [ 'redis' ],
};

/**
 * Builds the Playwright projects from the state and area tables.
 *
 * @since 2.5.0
 * @return {Object[]} The projects.
 */
const buildProjects = () => [
	{
		name: 'setup:site',
		testDir: '.',
		testMatch: 'setup.js',
		grep: /setup:site;/,
		teardown: 'teardown:site',
	},
	{ name: 'teardown:site', testDir: '.', testMatch: 'teardown.js' },
	...Object.entries( STATES ).map( ( [ state, { setup } ] ) => ( {
		name: `setup:${ state }`,
		testDir: '.',
		testMatch: 'setup.js',
		grep: setup,
		dependencies: [ 'setup:site' ],
	} ) ),
	...Object.entries( AREAS ).flatMap( ( [ folder, states ] ) =>
		states.map( ( state ) => ( {
			name: `${ state }:${ folder }`,
			testDir: `./specs/${ folder }`,
			testMatch: '**/*.spec.{js,ts}',
			grepInvert: STATES[ state ].skip,
			dependencies: [ `setup:${ state }` ],
		} ) )
	),
];

module.exports = { buildProjects };

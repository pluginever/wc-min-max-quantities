<?php
//phpcs:ignoreFile

use PluginEver\MinMaxQuantities\Installer;
use PluginEver\MinMaxQuantitiesPro\Installer as PremiumInstaller;

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// phpunit.xml.dist sets WP_TESTS_DIR; an exported value overrides it.
$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php\n";
	exit( 1 );
}

require_once "{$_tests_dir}/includes/functions.php";

/**
 * Load WooCommerce, the plugin under test and the plugins named in TEST_PLUGINS.
 *
 * @return void
 */
function _manually_load_plugins() {
	require_once dirname( __DIR__, 2 ) . '/woocommerce/woocommerce.php';
	require_once dirname( __DIR__ ) . '/wc-min-max-quantities.php';

	foreach ( array_filter( explode( ',', (string) getenv( 'TEST_PLUGINS' ) ) ) as $plugin ) {
		require_once dirname( __DIR__, 2 ) . '/' . $plugin;
	}
}

tests_add_filter( 'muplugins_loaded', '_manually_load_plugins' );

// Pro returns before booting without a valid licence; the licence reads the option wc_min_max_quantities_pro_license.
// composer test:unlicensed sets WCMMQP_TESTS_UNLICENSED to run the licence gate tests without it.
if ( ! getenv( 'WCMMQP_TESTS_UNLICENSED' ) ) {
	tests_add_filter(
		'pre_option_wc_min_max_quantities_pro_license',
		static function () {
			return array(
				'key'     => 'tests',
				'status'  => 'valid',
				'url'     => '',
				'expires' => '',
			);
		}
	);
}

// The test database starts empty, so WooCommerce creates its tables before any test runs.
tests_add_filter(
	'setup_theme',
	static function () {
		WC_Install::install();
		// Roles loaded before the install do not hold the capabilities it added.
		$GLOBALS['wp_roles'] = null;
		wp_roles();
	}
);

require_once "{$_tests_dir}/includes/bootstrap.php";

// Run the installers now that plugins_loaded has fired and services are bound.
wc_min_max_quantities()->make( Installer::class )->install();
if ( function_exists( 'WCMMQP' ) ) {
	WCMMQP()->make( PremiumInstaller::class )->install();
}

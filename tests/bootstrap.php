<?php
//phpcs:ignoreFile

use PluginEver\MinMaxQuantities\Installer;

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// phpunit.xml.dist sets WP_TESTS_DIR; an exported value overrides it.
$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php\n";
	exit( 1 );
}

require_once "{$_tests_dir}/includes/functions.php";

/**
 * Load WooCommerce and the plugin under test.
 *
 * @return void
 */
function _manually_load_plugins() {
	require_once dirname( __DIR__, 2 ) . '/woocommerce/woocommerce.php';
	require_once dirname( __DIR__ ) . '/wc-min-max-quantities.php';
}

tests_add_filter( 'muplugins_loaded', '_manually_load_plugins' );

// The test database starts empty, so WooCommerce creates its tables before any test runs.
tests_add_filter(
	'setup_theme',
	static function () {
		WC_Install::install();
	}
);

require_once "{$_tests_dir}/includes/bootstrap.php";

// Run the installer now that plugins_loaded has fired and services are bound.
wc_min_max_quantities()->make( Installer::class )->install();

<?php
/**
 * Plugin Name: Min Max Quantities E2E helpers
 * Description: What the e2e test site needs and a real store does not. Loaded only on the e2e test site, as an mu-plugin.
 *
 * @package PluginEver\MinMaxQuantities
 */

defined( 'ABSPATH' ) || exit;

// The test site has no licence server and Pro boots only with a valid licence, so Pro runs as on a licensed store.
add_filter(
	'pre_option_wc_min_max_quantities_pro_license',
	function ( $value ) {
		// A test that needs the site without a licence sets this option.
		if ( get_option( 'wcmmq_e2e_unlicensed' ) ) {
			return $value;
		}

		return array(
			'key'     => 'e2e-licence',
			'status'  => 'valid',
			'url'     => wp_parse_url( site_url(), PHP_URL_HOST ),
			'expires' => 'lifetime',
		);
	}
);

// WooCommerce sells whole quantities unless a store changes this filter; a test that needs such a store sets this option.
add_action(
	'woocommerce_init',
	function () {
		if ( get_option( 'wcmmq_e2e_decimals' ) ) {
			remove_filter( 'woocommerce_stock_amount', 'intval' );
			add_filter( 'woocommerce_stock_amount', 'floatval' );
		}
	}
);

// No express gateway works without an account, so a test that needs an express button sets this option.
add_action(
	'woocommerce_blocks_payment_method_type_registration',
	function ( $registry ) {
		if ( ! get_option( 'wcmmq_e2e_express' ) ) {
			return;
		}

		$registry->register(
			new class() extends Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
				protected $name = 'wcmmq_e2e_express';

				public function initialize() {}

				public function is_active() {
					return true;
				}

				public function get_payment_method_script_handles() {
					wp_register_script(
						'wcmmq-e2e-express',
						content_url( 'plugins/wc-min-max-quantities/tests/e2e/express-payment.js' ),
						array( 'wc-blocks-registry', 'wp-element' ),
						'1',
						true
					);

					return array( 'wcmmq-e2e-express' );
				}
			}
		);
	}
);

// Tells a test whether a web request, not only the command line, runs on the Redis object cache.
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'wcmmq-e2e/v1',
			'/cache',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function () {
					global $wp_object_cache;

					return array(
						'external'  => wp_using_ext_object_cache(),
						'connected' => method_exists( $wp_object_cache, 'redis_status' ) && (bool) $wp_object_cache->redis_status(),
					);
				},
			)
		);
	}
);

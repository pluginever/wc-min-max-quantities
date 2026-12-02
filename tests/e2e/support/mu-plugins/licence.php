<?php
/**
 * Plugin Name: E2E licence
 * Description: The test site has no licence server, and Pro boots only with a valid licence. This answers Pro's licence option with an active one, so the pro state runs Pro as a licensed store does.
 *
 * @package PluginEver\MinMaxQuantities
 */

add_filter(
	'pre_option_wc_min_max_quantities_pro_license',
	function ( $value ) {
		// J64 switches the licence off to see the site without it.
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

<?php
/**
 * Plugin Name: E2E cache probe
 * Description: Tells the redis area whether a web request, not only the command line, runs on the Redis object cache. Loaded only on the e2e test site.
 *
 * @package PluginEver\MinMaxQuantities
 */

defined( 'ABSPATH' ) || exit;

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

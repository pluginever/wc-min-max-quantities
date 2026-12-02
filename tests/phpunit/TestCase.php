<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

use PluginEver\MinMaxQuantities\Plugin;
use PluginEver\MinMaxQuantities\Tests\Support\Factories;

/**
 * Base test case.
 *
 * @since   2.4.4
 * @package PluginEver\MinMaxQuantities\Tests
 */
abstract class TestCase extends \WP_UnitTestCase {

	/**
	 * Plugin instance.
	 *
	 * @since 2.4.4
	 * @var Plugin
	 */
	protected Plugin $plugin;

	/**
	 * Product factories.
	 *
	 * @since 2.4.4
	 * @var Factories
	 */
	protected Factories $factories;

	/**
	 * Set up the test fixtures.
	 *
	 * @since 2.4.4
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->plugin    = wc_min_max_quantities();
		$this->factories = new Factories();
		wp_cache_flush();
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		wc_clear_notices();
	}

	/**
	 * Empty the cart and the notices the test left behind.
	 *
	 * @since 2.4.4
	 * @return void
	 */
	public function tearDown(): void {
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		wc_clear_notices();
		unset( $_POST, $_REQUEST['quantity'] );
		$_POST = array();
		parent::tearDown();
	}

	/**
	 * Log in as an administrator.
	 *
	 * @since 2.4.4
	 * @return void
	 */
	protected function as_admin(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Save the store-wide limits from the General settings tab.
	 *
	 * @since 2.4.4
	 * @param array<string, mixed> $limits Values keyed by option name without the wcmmq_ prefix, such as min_qty.
	 * @return void
	 */
	protected function set_global_limits( array $limits ): void {
		foreach ( $limits as $key => $value ) {
			update_option( 'wcmmq_' . $key, $value );
		}
		wp_cache_flush();
	}

	/**
	 * Save product-level limits as the product screen does, with Override Global ticked.
	 *
	 * @since 2.4.4
	 * @param int                  $product_id Product ID.
	 * @param array<string, mixed> $limits     Values keyed by meta key without the _wcmmq_ prefix, such as min_qty.
	 * @return void
	 */
	protected function set_product_limits( int $product_id, array $limits ): void {
		update_post_meta( $product_id, '_wcmmq_enable', 'yes' );
		foreach ( $limits as $key => $value ) {
			update_post_meta( $product_id, '_wcmmq_' . $key, $value );
		}
		wp_cache_flush();
	}

	/**
	 * Load the cart for a storefront request.
	 *
	 * @since 2.4.4
	 * @return \WC_Cart
	 */
	protected function cart(): \WC_Cart {
		if ( ! WC()->cart ) {
			wc_load_cart();
		}

		return WC()->cart;
	}

	/**
	 * The error notices queued for the shopper, as plain text.
	 *
	 * @since 2.4.4
	 * @return array<int, string>
	 */
	protected function error_notices(): array {
		return array_values( array_map( static fn( $notice ) => wp_strip_all_tags( $notice['notice'] ), wc_get_notices( 'error' ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Framework seam: the only place tests touch the framework API.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Register one component's hooks, as the plugin boot does.
	 *
	 * @param class-string $class Component class.
	 * @return object
	 */
	protected function boot_component( string $class ): object {
		// A fresh instance, because some components hook in their constructor; bound so the plugin resolves it too.
		$component = new $class( $this->plugin );
		$this->plugin->set( $class, $component );
		$component->register();

		return $component;
	}

	/**
	 * The stored database version.
	 *
	 * @return string
	 */
	protected function db_version(): string {
		return (string) $this->plugin->options->get_db_version();
	}

	/**
	 * Store a database version, as an older release left it.
	 *
	 * @param string $version Version.
	 * @return void
	 */
	protected function set_db_version( string $version ): void {
		$this->plugin->options->update_db_version( $version, true );
	}

	/**
	 * Ids of the admin notices queued for display; reading drains the queue.
	 *
	 * @return array<int, string>
	 */
	protected function queued_notices(): array {
		return array_values( wp_list_pluck( $this->plugin->notices->get_notices(), 'id' ) );
	}

	/**
	 * Dismiss an admin notice as the dismiss link does.
	 *
	 * @param string $id Notice id.
	 * @return void
	 */
	protected function dismiss_notice( string $id ): void {
		$this->plugin->notices->dismiss( $id );
	}

	/**
	 * Drop the cached settings so filters added by the test are read.
	 *
	 * @return void
	 */
	protected function reset_settings(): void {
		$this->plugin->set( 'settings', new \PluginEver\MinMaxQuantities\B8\Services\Settings( $this->plugin ) );
	}

	/**
	 * Settings tabs, keyed by id.
	 *
	 * @return array<string, string>
	 */
	protected function setting_tabs(): array {
		return $this->plugin->settings->get_groups();
	}

	/**
	 * Field ids of a settings tab.
	 *
	 * @param string $tab Tab id.
	 * @return array<int, string>
	 */
	protected function setting_ids( string $tab ): array {
		return array_values( array_filter( wp_list_pluck( $this->plugin->settings->get_fields( $tab ), 'id' ) ) );
	}

	/**
	 * Priority of a hook callback owned by an instance of a class, read from WordPress; false when not hooked.
	 *
	 * @param string $hook   Hook name.
	 * @param string $class  Owning class.
	 * @param string $method Method name; any when empty.
	 * @return int|false
	 */
	protected function hooked( string $hook, string $class, string $method = '' ) {
		global $wp_filter;
		foreach ( isset( $wp_filter[ $hook ] ) ? $wp_filter[ $hook ]->callbacks : array() as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$fn = $callback['function'];
				if ( is_array( $fn ) && is_a( $fn[0], $class, true ) && ( '' === $method || $method === $fn[1] ) ) {
					return $priority;
				}
			}
		}

		return false;
	}
}

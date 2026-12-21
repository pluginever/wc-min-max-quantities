<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

use PluginEver\MinMaxQuantitiesPro\Plugin;
use PluginEver\MinMaxQuantities\Tests\Premium\Support\Factories;

/**
 * Base test case.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
abstract class TestCase extends \WP_UnitTestCase {

	/**
	 * Plugin instance.
	 *
	 * @since 1.3.2
	 * @var Plugin
	 */
	protected Plugin $plugin;

	/**
	 * Product factories.
	 *
	 * @since 1.3.2
	 * @var Factories
	 */
	protected Factories $factories;

	/**
	 * Set up the test fixtures: an empty cart, no notices and no limits set.
	 *
	 * @since 1.3.2
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->plugin    = WCMMQP();
		$this->factories = new Factories();

		if ( null === WC()->session ) {
			WC()->initialize_session();
		}
		if ( null === WC()->cart ) {
			WC()->initialize_cart();
		}
		WC()->customer = new \WC_Customer( get_current_user_id(), true );
		WC()->cart->empty_cart();
		wc_clear_notices();
		// Enqueued assets live in globals the WP test case does not reset.
		$GLOBALS['wp_scripts'] = null;
		$GLOBALS['wp_styles']  = null;

		$options = array( 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_step', 'wcmmq_min_total', 'wcmmq_max_total', 'wcmmq_min_cart_qty', 'wcmmq_max_cart_qty', 'wcmmq_min_cart_total', 'wcmmq_max_cart_total', 'wcmmq_min_total_after_discount', 'wcmmq_role_limits', 'wcmmq_ignore_category_limits' );
		foreach ( $options as $option ) {
			update_option( $option, 'wcmmq_role_limits' === $option ? array() : '0' );
		}
	}

	/**
	 * Resolve the limits a shopper gets for a product, past the object cache.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $variation_id Variation ID.
	 * @return array
	 */
	protected function limits( int $product_id, int $variation_id = 0 ): array {
		wp_cache_flush();

		return (array) wcmmq_get_product_limits( $product_id, $variation_id );
	}

	/**
	 * Run the add to cart check as the product page form does.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $quantity     Quantity.
	 * @param int $variation_id Variation ID.
	 * @return bool
	 */
	protected function validate( int $product_id, int $quantity, int $variation_id = 0 ): bool {
		wp_cache_flush();

		return (bool) apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id );
	}

	/**
	 * Put a product in the cart and read the quantity back.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $quantity     Quantity.
	 * @param int $variation_id Variation ID.
	 * @return void
	 */
	protected function add_to_cart( int $product_id, int $quantity, int $variation_id = 0 ): void {
		$key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id );
		$this->assertNotFalse( $key );
		// Free raises a quantity below the minimum on add; set it back so a test can hold a cart under the limit.
		WC()->cart->set_quantity( $key, $quantity );
		WC()->cart->calculate_totals();
		$this->assertSame( $quantity, WC()->cart->get_cart_item( $key )['quantity'] );
	}

	/**
	 * Run the cart check WooCommerce runs on the cart and checkout pages.
	 *
	 * @return array<int, string> Error notices the plugin added.
	 */
	protected function check_cart(): array {
		wp_cache_flush();
		WC()->cart->calculate_totals();
		do_action( 'woocommerce_check_cart_items' );

		return $this->notices();
	}

	/**
	 * Error notices the plugin added.
	 *
	 * @return array<int, string>
	 */
	protected function notices(): array {
		$notices = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			if ( isset( $notice['data']['source'] ) && 'wcmmq' === $notice['data']['source'] ) {
				$notices[] = $notice['notice'];
			}
		}

		return $notices;
	}

	/**
	 * Capture what a callback prints.
	 *
	 * @param callable $callback Callback.
	 * @return string
	 */
	protected function output( callable $callback ): string {
		ob_start();
		$callback();

		return (string) ob_get_clean();
	}

	/**
	 * Load the admin as a wp-admin request does: free's admin, then Pro through its real on_init path.
	 *
	 * @return void
	 */
	/**
	 * Read a rule back from its post.
	 *
	 * @param int $id Rule ID.
	 * @return array|null Name, status, priority, conditions and actions, or null when there is no rule.
	 */
	protected function stored_rule( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || 'wcmmq_rule' !== $post->post_type ) {
			return null;
		}

		return array(
			'name'       => $post->post_title,
			'status'     => 'publish' === $post->post_status ? 'active' : 'inactive',
			'priority'   => (int) $post->menu_order,
			'conditions' => get_post_meta( $id, '_wcmmq_conditions', true ),
			'actions'    => get_post_meta( $id, '_wcmmq_actions', true ),
		);
	}

	protected function load_admin(): void {
		set_current_screen( 'dashboard' );
		$this->boot_free_admin();
		$this->boot_pro();
	}

	/*
	|--------------------------------------------------------------------------
	| Framework seam: the only place tests touch the framework API.
	|--------------------------------------------------------------------------
	*/

	/**
	 * Boot free's admin, which free does at its own boot only when is_admin() was already true.
	 *
	 * @return void
	 */
	protected function boot_free_admin(): void {
		wc_min_max_quantities()->boot( array( \PluginEver\MinMaxQuantities\Admin\Admin::class ) );
	}

	/**
	 * Boot Pro's components and integrations again, so each reads the settings and screen the test set.
	 *
	 * @return void
	 */
	protected function boot_pro(): void {
		wc_min_max_quantities()->boot( $this->plugin->components );
		wc_min_max_quantities()->integrations->register_integrations();
	}

	/**
	 * Pro's version.
	 *
	 * @return string
	 */
	protected function plugin_version(): string {
		return (string) $this->plugin->version;
	}

	/**
	 * Pro's plugin basename, as the plugins screen passes it.
	 *
	 * @return string
	 */
	protected function plugin_basename(): string {
		return (string) $this->plugin->basename();
	}

	/**
	 * Whether Pro's licence passes.
	 *
	 * @return bool
	 */
	protected function licence_is_valid(): bool {
		return (bool) $this->plugin->license->is_valid();
	}

	/**
	 * The stored database version.
	 *
	 * @return string
	 */
	protected function db_version(): string {
		return (string) get_option( 'wcmmqpro_db_version' );
	}

	/**
	 * Store a database version, as an older release left it.
	 *
	 * @param string $version Version.
	 * @return void
	 */
	protected function set_db_version( string $version ): void {
		update_option( 'wcmmqpro_db_version', $version );
	}

	/**
	 * Pro's installer.
	 *
	 * @return \PluginEver\MinMaxQuantitiesPro\Installer
	 */
	protected function installer(): \PluginEver\MinMaxQuantitiesPro\Installer {
		return $this->plugin->make( \PluginEver\MinMaxQuantitiesPro\Installer::class );
	}

	/**
	 * Drop free's cached settings so filters added by the test are read.
	 *
	 * @return void
	 */
	protected function reset_settings(): void {
		wc_min_max_quantities()->set( 'settings', new \PluginEver\MinMaxQuantities\Settings( wc_min_max_quantities() ) );
	}

	/**
	 * Leave the admin and sign out after each test.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		$GLOBALS['current_screen'] = null;
		unset( $_POST, $_GET, $_REQUEST );
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		parent::tearDown();
	}
}

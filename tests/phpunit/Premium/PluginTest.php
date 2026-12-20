<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

use PluginEver\MinMaxQuantities\B8\Addons\Addons;

/**
 * Tests for Pro's boot and its plugins screen links.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class PluginTest extends TestCase {

	// Tests: the free plugin booted first, then Pro booted on the free plugin's loaded hook.
	// Breaks: every Pro rule, because Pro registers nothing until free has loaded.
	// Why: Pro depends on free's classes and hooks by name, so the suite must prove the load order.
	public function testFreeLoadedBeforePro(): void {
		$this->assertGreaterThan( 0, did_action( 'wc_min_max_quantities_loaded' ) );
		$this->assertSame( '1.3.2', $this->plugin_version() );
		$this->assertTrue( defined( 'WCMMQ_PRO_VERSION' ) );
	}

	// -- Boot ---------------------------------------------------------------

	// Tests: booting Pro's components turns its cart rules on: a role limit applies only once they have booted.
	// Breaks: Cart left out of Plugin::$components.
	// Why: Pro's limits would not apply on the storefront.
	public function testComponentsBootCartRules(): void {
		$product = $this->factories->simple_product();
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12' ) );
		$this->factories->sign_in( 'customer' );
		remove_all_filters( 'wc_min_max_quantities_product_limits' );
		$this->assertEquals( 0, $this->limits( $product->get_id() )['min_qty'] );

		$this->boot_pro();
		$this->assertEquals( 12, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: Pro adds itself to free's registry only once WooCommerce has loaded.
	// Breaks: the did_action( 'woocommerce_loaded' ) check in wc-min-max-quantities-pro.php.
	// Why: without WooCommerce, is_product() does not exist and every front-end page is a fatal error.
	public function testProStaysOutWithoutWooCommerce(): void {
		global $wp_actions;
		$addons = $this->createMock( Addons::class );
		$addons->expects( $this->once() )->method( 'add' );
		$loaded = $wp_actions['woocommerce_loaded'];

		unset( $wp_actions['woocommerce_loaded'] );
		do_action( 'wc_min_max_quantities_register_addons', $addons );

		$wp_actions['woocommerce_loaded'] = $loaded;
		do_action( 'wc_min_max_quantities_register_addons', $addons );
	}

	/**
	 * Hooks only Pro's admin components register: Actions, Settings and MetaBoxes (Admin's own admin_enqueue_scripts is shared, so AdminTest proves it by the enqueued script).
	 *
	 * @return array<int, string>
	 */
	protected function admin_hooks(): array {
		return array( 'admin_post_wcmmq_save_role', 'wp_ajax_wcmmq_pro_search_products', 'wp_ajax_wcmmq_pro_search_categories', 'wc_min_max_quantities_settings_roles', 'product_cat_add_form_fields', 'product_cat_edit_form_fields', 'woocommerce_product_after_variable_attributes' );
	}

	// Tests: outside wp-admin no admin component boots; in wp-admin it boots Actions, Settings and MetaBoxes.
	// Breaks: Admin::autoload, or a component dropped from Admin's boot list.
	// Why: store owners would lose role, category and variation limits screens, or admin code would load on the storefront.
	public function testComponentsBootAdminOnlyInAdmin(): void {
		$this->boot_pro();
		foreach ( $this->admin_hooks() as $hook ) {
			$this->assertFalse( has_action( $hook ), $hook );
		}

		set_current_screen( 'dashboard' );
		$this->boot_pro();
		foreach ( $this->admin_hooks() as $hook ) {
			$this->assertTrue( has_action( $hook ), $hook );
		}
	}

	// Tests: both vendor integrations register when multi vendor support is on, and neither when off.
	// Breaks: is_enabled() not reading wcmmq_enable_multivendor, or an integration left out of register_integrations.
	// Why: vendors could not set limits, or vendor code would load on stores that turned it off.
	public function testIntegrationsRegisterBySwitch(): void {
		$hooks = array( 'wcfm_product_manage_fields_pricing', 'after_wcfm_products_manage_meta_save', 'mvx_frontend_dashboard_product_options_pricing', 'mvx_process_product_object' );
		update_option( 'wcmmq_enable_multivendor', 'no' );
		$this->boot_pro();
		foreach ( $hooks as $hook ) {
			$this->assertFalse( has_action( $hook ), $hook );
		}

		update_option( 'wcmmq_enable_multivendor', 'yes' );
		$this->boot_pro();
		foreach ( $hooks as $hook ) {
			$this->assertTrue( has_action( $hook ), $hook );
		}
	}

	// Tests: the variation quantity script loads on product and cart pages only.
	// Breaks: the is_product() || is_cart() condition in Plugin::enqueue_scripts.
	// Why: a variation's step would not reach the quantity input, or the script would load site wide.
	public function testVariationScriptOnProductAndCartPagesOnly(): void {
		$this->go_to( home_url( '/' ) );
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'wcmmq-pro-variation', 'enqueued' ) );

		$this->go_to( get_permalink( $this->factories->simple_product()->get_id() ) );
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'wcmmq-pro-variation', 'enqueued' ) );
		$this->assertStringContainsString( "on( 'show_variation'", implode( '', wp_scripts()->get_data( 'wcmmq-pro-variation', 'after' ) ) );
	}

	// Tests: Pro declares HPOS and cart and checkout blocks compatibility on before_woocommerce_init.
	// Breaks: Plugin::before_woocommerce_init or its feature ids.
	// Why: WooCommerce would flag Pro as incompatible and warn store owners who use HPOS or the block checkout.
	public function testDeclaresWooCommerceFeatureCompatibility(): void {
		// The test site loads Pro from outside its plugins folder, so WooCommerce logs each declaration as an unknown plugin instead of storing it.
		$declared = array();
		add_filter( 'woocommerce_logger_log_message', static function ( $message ) use ( &$declared ) {
			if ( preg_match( "/Invalid plugin file '.*wc-min-max-quantities-pro\\.php' for feature '(\\w+)'/", $message, $m ) ) {
				$declared[] = $m[1];
			}
			return $message;
		} );
		// Querying processes declarations still queued from the bootstrap, so only this action's are counted.
		\Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_plugins_for_feature( 'custom_order_tables' );
		$declared = array();
		do_action( 'before_woocommerce_init' );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::get_compatible_plugins_for_feature( 'custom_order_tables' );

		$this->assertSame( array( 'custom_order_tables', 'cart_checkout_blocks' ), array_values( array_unique( $declared ) ) );
	}

	// -- Plugins screen -----------------------------------------------------

	// Tests: Pro's row on the plugins screen gets a Settings link first.
	// Breaks: plugin_action_links, its filter name or the merge order.
	// Why: store owners would lose the shortcut to the settings page.
	public function testSettingsActionLink(): void {
		$links = apply_filters( 'plugin_action_links_' . $this->plugin_basename(), array( 'deactivate' => 'x' ) );

		$this->assertSame( array( 'settings', 'deactivate' ), array_keys( $links ) );
		$this->assertStringContainsString( 'admin.php?page=wc-min-max-quantities', $links['settings'] );
	}

	// Tests: Pro's row gets Documentation and Support links, and other plugins' rows are untouched.
	// Breaks: the basename check in plugin_row_meta.
	// Why: every plugin's row would carry Pro's links, or Pro's would lose them.
	public function testRowMetaLinks(): void {
		$links = apply_filters( 'plugin_row_meta', array(), $this->plugin_basename(), array(), '' );
		$this->assertSame( array( 'docs', 'support' ), array_keys( $links ) );
		$this->assertStringContainsString( 'https://pluginever.com/support/', $links['support'] );

		$this->assertSame( array(), apply_filters( 'plugin_row_meta', array(), 'akismet/akismet.php', array(), '' ) );
	}

	// Tests: free and Pro share one limits service, and it is Pro's.
	// Breaks: Pro no longer binding its service under free's name.
	// Why: free would read limits from an object that knows no roles or categories.
	public function testFreeAndProShareOneLimitsService(): void {
		$this->assertInstanceOf( \PluginEver\MinMaxQuantitiesPro\Services\Limits::class, wc_min_max_quantities()->limits );
		$this->assertSame( wc_min_max_quantities()->limits, \PluginEver\MinMaxQuantitiesPro\Plugin::instance()->limits );
	}
}

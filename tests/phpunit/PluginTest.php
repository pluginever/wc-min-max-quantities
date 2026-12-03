<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

use PluginEver\MinMaxQuantities\Plugin;

/**
 * Smoke tests: the plugin booted and the factories work.
 *
 * @since   2.4.4
 * @package PluginEver\MinMaxQuantities\Tests
 */
class PluginTest extends TestCase {

	// Tests: wc_min_max_quantities() returns the booted Plugin with the version of the main file.
	// Breaks: every limit, cart check and settings screen, because none of them are registered.
	// Why: the harness proves nothing until it proves the plugin booted inside WordPress.
	public function testPluginBooted(): void {
		$this->assertSame( '2.4.5', WCMMQ_VERSION );
		$this->assertGreaterThan( 0, did_action( 'wc_min_max_quantities_loaded' ) );
	}

	// Tests: the plugin declares itself compatible with HPOS and the block cart and checkout.
	// Breaks: the before_woocommerce_init declaration removed from the main file.
	// Why: WooCommerce would flag the plugin as incompatible and warn store owners off HPOS and the blocks.
	public function testItDeclaresWooCommerceFeatureCompatibility(): void {
		// The test site's plugins folder does not hold this plugin, so list it where get_plugins() looks first.
		wp_cache_set( 'plugins', array( '' => array( 'wc-min-max-quantities/wc-min-max-quantities.php' => array( 'Name' => 'Min Max Quantities' ) ) ), 'plugins' );
		$features = wc_get_container()->get( \Automattic\WooCommerce\Internal\Features\FeaturesController::class );

		$compatible = $features->get_compatible_features_for_plugin( 'wc-min-max-quantities/wc-min-max-quantities.php' )['compatible'];

		$this->assertContains( 'custom_order_tables', $compatible );
		$this->assertContains( 'cart_checkout_blocks', $compatible );
	}

	// Tests: woocommerce_loaded boots the components, so the cart rules are hooked at the priorities Pro relies on.
	// Breaks: the boot moved off woocommerce_loaded or a component dropped.
	// Why: without the boot no limit is enforced anywhere.
	public function testWooCommerceLoadedHooksTheCartRules(): void {
		$this->assertSame( 0, $this->hooked( 'woocommerce_loaded', Plugin::class, 'woocommerce_loaded' ) );
		$this->assertSame( 20, has_filter( 'woocommerce_add_to_cart_validation', array( 'PluginEver\MinMaxQuantities\Cart', 'add_to_cart_validation' ) ) );
		$this->assertSame( 20, has_action( 'woocommerce_check_cart_items', array( 'PluginEver\MinMaxQuantities\Cart', 'check_cart_items' ) ) );
	}

	// Tests: the Plugins screen row gets Settings first and Go Pro while Pro is inactive, and no Go Pro once Pro is active.
	// Breaks: plugin_action_links unhooked or the Pro check inverted.
	// Why: Settings is how owners find the screen; Go Pro must vanish for paying customers.
	public function testTheActionLinksShowSettingsAndGoProOnlyWithoutPro(): void {
		$links = apply_filters( 'plugin_action_links_' . plugin_basename( WCMMQ_FILE ), array( 'deactivate' => 'x' ) );
		$this->assertSame( array( 'settings', 'go_pro', 'deactivate' ), array_keys( $links ) );
		$this->assertStringContainsString( 'page=wc-min-max-quantities', $links['settings'] );

		update_option( 'active_plugins', array( 'wc-min-max-quantities-pro/wc-min-max-quantities-pro.php' ) );
		$links = apply_filters( 'plugin_action_links_' . plugin_basename( WCMMQ_FILE ), array() );
		$this->assertSame( array( 'settings' ), array_keys( $links ) );
	}

	// Tests: plugin_row_meta adds Documentation and Support to this plugin's row only.
	// Breaks: the basename check removed.
	// Why: links on another plugin's row would point its users at us.
	public function testTheRowMetaAddsDocsAndSupportToOurRowOnly(): void {
		$this->assertSame( array( 'docs', 'support' ), array_keys( apply_filters( 'plugin_row_meta', array(), plugin_basename( WCMMQ_FILE ) ) ) );
		$this->assertSame( array(), apply_filters( 'plugin_row_meta', array(), 'akismet/akismet.php' ) );
	}

	// Tests: on an admin request the plugin's own boot attaches every admin component.
	// Breaks: Admin dropped from the components, its is_admin() check inverted, or a child component dropped.
	// Why: the admin tests register components themselves; this proves the plugin does it too.
	public function testTheAdminBootAttachesEveryAdminComponent(): void {
		$this->assertFalse( $this->hooked( 'admin_init', 'PluginEver\\MinMaxQuantities\\Admin\\Notices' ) );
		set_current_screen( 'dashboard' );
		do_action( 'woocommerce_loaded' );

		$expected = array(
			'Admin'     => array( 'admin_enqueue_scripts', 'enqueue_scripts' ),
			'Menu'      => array( 'admin_menu', 'register_menu' ),
			'Settings'  => array( 'wc_min_max_quantities_admin_pages', '' ),
			'MetaBoxes' => array( 'woocommerce_product_options_general_product_data', '' ),
			'Actions'   => array( 'woocommerce_process_product_meta', '' ),
			'Notices'   => array( 'admin_init', 'admin_notices' ),
			'Feedback'  => array( 'wp_ajax_wc_min_max_quantities_feedback', '' ),
		);
		foreach ( $expected as $class => $hook ) {
			$this->assertNotFalse( $this->hooked( $hook[0], 'PluginEver\\MinMaxQuantities\\Admin\\' . $class, $hook[1] ), $class );
		}
	}

	// Tests: on a storefront request the admin components are not attached.
	// Breaks: the is_admin() check removed.
	// Why: admin code on every page view costs the shopper.
	public function testTheStorefrontBootAttachesNoAdminComponent(): void {
		set_current_screen( 'front' );
		do_action( 'woocommerce_loaded' );

		$this->assertFalse( $this->hooked( 'admin_init', 'PluginEver\\MinMaxQuantities\\Admin\\Notices' ) );
	}
}

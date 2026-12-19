<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Admin;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for Pro's settings tabs and fields, resolved through free's settings service.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Admin
 */
class SettingsTest extends TestCase {

	/**
	 * Resolve the settings page as free builds it, with Pro's filters on.
	 *
	 * @return array<string, array> Fields keyed by id, per tab.
	 */
	protected function settings(): array {
		$this->load_admin();
		$this->reset_settings();

		return $this->setting_fields();
	}

	/**
	 * Every Pro field: tab, id, type and default.
	 *
	 * @return array
	 */
	public function fields(): array {
		return array(
			array( 'general', 'wcmmq_min_total', 'number', '0' ),
			array( 'general', 'wcmmq_max_total', 'number', '0' ),
			array( 'general', 'wcmmq_min_total_after_discount', 'number', '0' ),
			array( 'general', 'wcmmq_ignore_category_limits', 'checkbox', null ),
			array( 'advanced', 'wcmmq_enable_product_message', 'checkbox', 'no' ),
			array( 'advanced', 'wcmmq_rules_conditions_message', 'textarea', 'Please note the following rules and conditions:' ),
			array( 'advanced', 'wcmmq_product_message_position', 'select', 'after' ),
			array( 'advanced', 'wcmmq_min_qty_label', 'text', 'Minimum quantity' ),
			array( 'advanced', 'wcmmq_max_qty_label', 'text', 'Maximum quantity' ),
			array( 'translations', 'wcmmq_min_qty_notice', 'textarea', 'The minimum allowed quantity for {product_name} is {min_qty}.' ),
			array( 'translations', 'wcmmq_max_qty_notice', 'textarea', 'The maximum allowed quantity for {product_name} is {max_qty}.' ),
			array( 'translations', 'wcmmq_min_total_notice', 'textarea', 'The minimum allowed total price for {product_name} is {min_total}.' ),
			array( 'translations', 'wcmmq_max_total_notice', 'textarea', 'The maximum allowed total price for {product_name} is {max_total}.' ),
			array( 'translations', 'wcmmq_step_notice', 'textarea', 'The quantity of {product_name} must be purchased in groups of {step}.' ),
			array( 'translations', 'wcmmq_min_cart_qty_notice', 'textarea', 'The minimum required quantity in the cart is {min_cart_qty}. Please consider increasing the quantity in your cart.' ),
			array( 'translations', 'wcmmq_max_cart_qty_notice', 'textarea', 'The maximum allowed order quantity is {max_cart_qty}. Please reduce the quantity in your cart.' ),
			array( 'translations', 'wcmmq_min_cart_total_notice', 'textarea', 'The minimum allowed order total value is {min_cart_total}. Please consider increasing the quantity in your cart.' ),
			array( 'translations', 'wcmmq_max_cart_total_notice', 'textarea', 'The maximum allowed order total value is {max_cart_total}. Please reduce the quantity in your cart.' ),
			array( 'translations', 'wcmmq_min_cat_qty_notice', 'textarea', 'You must have at least {min_cat_qty} items from the {category_name} category.' ),
			array( 'translations', 'wcmmq_max_cat_qty_notice', 'textarea', 'You can have a maximum of {max_cat_qty} different items from the {category_name} category.' ),
			array( 'translations', 'wcmmq_min_cat_total_notice', 'textarea', 'You must purchase at least {min_cat_total} worth of products from the {category_name} category.' ),
			array( 'translations', 'wcmmq_max_cat_total_notice', 'textarea', 'You can purchase a maximum of {max_cat_total} worth of products from the {category_name} category.' ),
			array( 'translations', 'wcmmq_min_products_qty_notice', 'textarea', 'You must purchase at least {min_products_qty} different products from the {category_name} category.' ),
			array( 'translations', 'wcmmq_max_products_qty_notice', 'textarea', 'You can purchase a maximum of {max_products_qty} different products from the {category_name} category.' ),
		);
	}

	// Tests: Pro adds the Advanced, Roles and Translations tabs after free's General tab.
	// Breaks: the legacy tabs filter bridge in free, or add_settings_tabs.
	// Why: store owners would lose the screens for the product message, role limits and notice texts.
	public function testTabs(): void {
		$this->assertSame( array( 'general', 'advanced', 'roles', 'translations' ), array_keys( $this->settings() ) );
	}

	// Tests: each Pro field reaches its tab with its id, type and default.
	// Breaks: add_general_settings, add_advanced_settings or add_translations_settings renaming, moving, retyping a field or changing its default.
	// Why: a renamed id orphans the saved value; a changed default changes behaviour for every store that never saved.
	/**
	 * @dataProvider fields
	 */
	public function testField( string $tab, string $id, string $type, ?string $default ): void {
		$settings = $this->settings();

		$this->assertArrayHasKey( $id, $settings[ $tab ] );
		$this->assertSame( $type, $settings[ $tab ][ $id ]['type'] );
		$this->assertSame( $default, $settings[ $tab ][ $id ]['default'] );
	}

	// Tests: the product totals sit before the step field on the General tab, and the position select offers after and before.
	// Breaks: the array_splice index on wcmmq_step, or the position options.
	// Why: fields would show out of order, or the position setting could not be chosen.
	public function testFieldOrderAndPositionOptions(): void {
		if ( PHP_VERSION_ID < 80000 ) {
			$this->markTestSkipped( 'T004: the framework sorts fields with uasort on an equal priority (b8 Services/Settings.php:93), which is unstable before PHP 8.0, so PHP 7.4 shows the fields out of order.' );
		}

		$settings = $this->settings();

		$this->assertSame( array( 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_min_total', 'wcmmq_max_total', 'wcmmq_step' ), array_slice( array_keys( $settings['general'] ), 0, 5 ) );
		$this->assertSame( array( 'after', 'before' ), array_keys( $settings['advanced']['wcmmq_product_message_position']['options'] ) );
	}

	// Tests: each settings filter Pro hooks adds its tab or fields when fired.
	// Breaks: add_settings_tabs, add_general_settings, add_advanced_settings or add_translations_settings no longer hooked.
	// Why: the roles tab or Pro's fields would vanish from the settings page.
	public function testSettingsFiltersAddProTabsAndFields(): void {
		$this->load_admin();
		$ids = static function ( array $fields ): array {
			return array_values( array_filter( wp_list_pluck( $fields, 'id' ) ) );
		};

		$this->assertArrayHasKey( 'roles', apply_filters( 'wc_min_max_quantities_settings_tabs', array() ) );
		$this->assertContains( 'wcmmq_min_total', $ids( apply_filters( 'wc_min_max_quantities_general_settings', array() ) ) );
		$this->assertContains( 'wcmmq_enable_product_message', $ids( apply_filters( 'wc_min_max_quantities_advanced_settings', array() ) ) );
		$this->assertContains( 'wcmmq_step_notice', $ids( apply_filters( 'wc_min_max_quantities_translations_settings', array() ) ) );
	}

	// Tests: the multi vendor switch is hidden when neither WCFM Marketplace nor MultiVendorX (MVX) is active.
	// Breaks: the class_exists check in add_general_settings.
	// Why: the switch would show on stores with no vendor plugin, where it does nothing.
	public function testMultivendorFieldHiddenWithoutVendorPlugin(): void {
		$this->assertFalse( class_exists( '\\WCFMmp' ) || class_exists( '\\MVX' ) );
		$this->assertArrayNotHasKey( 'wcmmq_enable_multivendor', $this->settings()['general'] );
	}

	// Tests: the multi vendor switch shows when WCFM Marketplace is active.
	// Breaks: the class_exists check in add_general_settings.
	// Why: stores with a vendor plugin could not turn vendor limits on.
	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testMultivendorFieldShownWithVendorPlugin(): void {
		eval( 'class WCFMmp {}' );
		$this->assertSame( 'checkbox', $this->settings()['general']['wcmmq_enable_multivendor']['type'] );
	}

	// -- Roles tab ------------------------------------------------------------

	// Tests: the roles tab lists every editable role with its state and links each to its edit view.
	// Breaks: render_roles_settings or the list templates.
	// Why: store owners could not reach or see role limits.
	public function testRolesListView(): void {
		$this->load_admin();
		$this->factories->role_limits( 'customer', array() );
		$html = $this->output( static function () {
			do_action( 'wc_min_max_quantities_settings_roles' );
		} );

		foreach ( array_keys( get_editable_roles() ) as $role ) {
			$this->assertStringContainsString( 'tab=roles&#038;role=' . $role . '"', $html );
		}
		$this->assertSame( 1, substr_count( $html, 'dashicons-yes' ) );
		$this->assertStringContainsString( 'All products', $html );
	}

	// Tests: ?role=customer shows that role's saved limits in the edit form with the save action and nonce.
	// Breaks: the role lookup, the limits passed to the template, or the form fields.
	// Why: saved role limits would show blank and be wiped on the next save.
	public function testRolesEditView(): void {
		$this->load_admin();
		$this->factories->role_limits( 'customer', array( 'min_qty' => '4' ) );
		$_GET['role'] = 'customer';
		$html = $this->output( static function () {
			do_action( 'wc_min_max_quantities_settings_roles' );
		} );

		$this->assertStringContainsString( 'name="role" id="role" value="customer"', $html );
		$this->assertStringContainsString( 'name="wcmmq_min_qty" id="wcmmq_min_qty" value="4"', $html );
		$this->assertStringContainsString( 'name="action" value="wcmmq_save_role"', $html );
		$this->assertStringContainsString( 'name="_wpnonce"', $html );
	}

	// Tests: an unknown role redirects back to the list.
	// Breaks: the isset( $roles[ $role ] ) guard.
	// Why: the edit form would open for a role that does not exist and save limits nobody gets.
	public function testUnknownRoleRedirectsToList(): void {
		$this->load_admin();
		$_GET['role'] = 'nobody';
		add_filter( 'wp_redirect', static function ( $location ) {
			throw new \RuntimeException( 'redirect:' . $location );
		} );

		try {
			$this->output( static function () {
				do_action( 'wc_min_max_quantities_settings_roles' );
			} );
			$this->fail( 'No redirect.' );
		} catch ( \RuntimeException $e ) {
			$this->assertStringStartsWith( 'redirect:', $e->getMessage() );
			$this->assertStringNotContainsString( 'role=', $e->getMessage() );
		} finally {
			while ( ob_get_level() > 1 ) {
				ob_end_clean();
			}
		}
	}
}

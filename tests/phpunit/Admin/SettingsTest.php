<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Settings;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the settings screen.
 */
class SettingsTest extends TestCase {

	/**
	 * Settings screen under test.
	 *
	 * @var Settings
	 */
	private Settings $screen;

	/**
	 * Register the settings screen as the admin boot does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		set_current_screen( 'dashboard' );
		$GLOBALS['title'] = 'Min Max Quantities';
		require_once WC()->plugin_path() . '/includes/admin/wc-admin-functions.php';
		require_once WC()->plugin_path() . '/includes/admin/class-wc-admin-settings.php';
		$this->screen = $this->boot_component( Settings::class );
		$this->reset_settings();
	}

	/**
	 * Reset the screen.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		$this->reset_settings();
		set_current_screen( 'front' );
		parent::tearDown();
	}

	/**
	 * Post the settings form to admin-post.php and return the redirect target.
	 *
	 * @param array<string, mixed> $post Form values.
	 * @param bool                 $nonce Whether to send a valid nonce.
	 * @return string
	 */
	private function save( array $post, bool $nonce = true ): string {
		$action = 'wc_min_max_quantities_save_settings';
		$_POST  = $_REQUEST = array_merge( array( 'tab' => 'general', '_wpnonce' => $nonce ? wp_create_nonce( $action ) : 'bad' ), $post );
		add_filter(
			'wp_redirect',
			static function ( $location ) {
				throw new \RuntimeException( $location );
			}
		);
		try {
			do_action( 'admin_post_' . $action );
		} catch ( \RuntimeException $e ) {
			return $e->getMessage();
		}

		return '';
	}

	/*
	|--------------------------------------------------------------------------
	| Fields
	|--------------------------------------------------------------------------
	*/

	// Tests: the General tab holds the three product and four cart limit fields.
	// Breaks: a field id renamed or dropped.
	// Why: the field id is the option the cart reads.
	public function testTheGeneralTabHoldsEveryLimitField(): void {
		$this->assertSame( 'General', apply_filters( 'wc_min_max_quantities_settings', array() )['general']['title'] );
		$this->assertSame(
			array( 'wcmmq_product_restrictions', 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_step', 'wcmmq_product_restrictions', 'wcmmq_order_restrictions', 'wcmmq_min_cart_qty', 'wcmmq_max_cart_qty', 'wcmmq_min_cart_total', 'wcmmq_max_cart_total', 'wcmmq_order_restrictions' ),
			$this->setting_ids( 'general' )
		);
	}

	// Tests: the page is registered under the admin pages filter with manage_options.
	// Breaks: register_page unhooked or the capability changed.
	// Why: without it the screen has no menu entry.
	public function testThePageIsRegisteredForManageOptions(): void {
		$pages = apply_filters( 'wc_min_max_quantities_admin_pages', array() );

		$this->assertSame( array( 'wc-min-max-quantities', 'manage_options' ), array( $pages[0]['slug'], $pages[0]['capability'] ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Saving
	|--------------------------------------------------------------------------
	*/

	// Tests: an administrator saving the form stores every field, then is sent back to the tab.
	// Breaks: save_fields not reaching woocommerce_update_options.
	// Why: limits the owner types must reach the cart.
	public function testAnAdministratorSavesEveryField(): void {
		$this->as_admin();
		$values = array( 'wcmmq_min_qty' => '2', 'wcmmq_max_qty' => '9', 'wcmmq_step' => '3', 'wcmmq_min_cart_qty' => '1', 'wcmmq_max_cart_qty' => '20', 'wcmmq_min_cart_total' => '49.99', 'wcmmq_max_cart_total' => '500' );

		$this->assertStringContainsString( 'tab=general', $this->save( $values ) );

		foreach ( $values as $option => $value ) {
			$this->assertSame( $value, get_option( $option ), $option );
		}
	}

	// Tests: markup in a field is stripped on save.
	// Breaks: the WooCommerce sanitising skipped.
	// Why: a stored script would run on the settings screen.
	public function testMarkupIsStrippedOnSave(): void {
		$this->as_admin();

		$this->save( array( 'wcmmq_min_qty' => '<script>x</script>4' ) );

		$this->assertSame( '4', get_option( 'wcmmq_min_qty' ) );
	}

	// Tests: a save without a valid nonce is refused and stores nothing.
	// Breaks: the nonce check removed.
	// Why: a forged link could change the store's limits.
	public function testASaveWithoutAValidNonceIsRefused(): void {
		$this->as_admin();
		update_option( 'wcmmq_min_qty', '1' );

		$this->expectException( \WPDieException::class );
		try {
			$this->save( array( 'wcmmq_min_qty' => '7' ), false );
		} finally {
			$this->assertSame( '1', get_option( 'wcmmq_min_qty' ) );
		}
	}

	// Tests: a user without manage_options is refused and stores nothing.
	// Breaks: the capability check removed.
	// Why: a shop manager or customer must not change store-wide limits.
	public function testAUserWithoutManageOptionsIsRefused(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		update_option( 'wcmmq_min_qty', '1' );

		$this->expectException( \WPDieException::class );
		try {
			$this->save( array( 'wcmmq_min_qty' => '7' ) );
		} finally {
			$this->assertSame( '1', get_option( 'wcmmq_min_qty' ) );
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Extension
	|--------------------------------------------------------------------------
	*/

	// Tests: a tab added through wc_min_max_quantities_settings_tabs appears, and wc_min_max_quantities_{tab}_settings fills it.
	// Breaks: either back-compat filter dropped.
	// Why: the Pro add-on adds its tabs and fields this way.
	public function testThirdPartyTabsAndFieldsAreHonoured(): void {
		add_filter( 'wc_min_max_quantities_settings_tabs', static fn( $tabs ) => $tabs + array( 'roles' => 'Roles' ) );
		add_filter( 'wc_min_max_quantities_roles_settings', static fn( $fields ) => array_merge( $fields, array( array( 'id' => 'wcmmq_role_rule', 'type' => 'text', 'title' => 'Rule' ) ) ) );
		add_filter( 'wc_min_max_quantities_general_settings', static fn( $fields ) => array_merge( $fields, array( array( 'id' => 'wcmmq_extra', 'type' => 'text', 'title' => 'Extra' ) ) ) );

		$this->assertSame( array( 'general' => 'General', 'roles' => 'Roles' ), $this->setting_tabs() );
		$this->assertSame( array( 'wcmmq_role_rule' ), $this->setting_ids( 'roles' ) );
		$this->assertContains( 'wcmmq_extra', $this->setting_ids( 'general' ) );
	}

	// Tests: a field added by an extension is saved by the same form.
	// Breaks: saving only the plugin's own fields.
	// Why: Pro settings are saved by the free form.
	public function testAThirdPartyFieldIsSaved(): void {
		$this->as_admin();
		add_filter( 'wc_min_max_quantities_settings_tabs', static fn( $tabs ) => $tabs + array( 'roles' => 'Roles' ) );
		add_filter( 'wc_min_max_quantities_roles_settings', static fn( $fields ) => array( array( 'id' => 'wcmmq_role_rule', 'type' => 'text', 'title' => 'Rule' ) ) );

		$this->save( array( 'tab' => 'roles', 'wcmmq_role_rule' => 'editor' ) );

		$this->assertSame( 'editor', get_option( 'wcmmq_role_rule' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Screen
	|--------------------------------------------------------------------------
	*/

	// Tests: the screen renders the form inside a woocommerce wrapper, fires the per-tab action, links the docs and shows the premium card without Pro.
	// Breaks: wrap_classes, render_nav_extras, the tab action or the sidebar dropped.
	// Why: Pro hooks the per-tab action; WooCommerce styles need the class.
	public function testTheScreenRendersFormDocsAndPremiumCard(): void {
		$this->as_admin();
		$fired = 0;
		add_action( 'wc_min_max_quantities_settings_general', function () use ( &$fired ) { $fired++; } );

		ob_start();
		$this->screen->render();
		$html = ob_get_clean();

		$this->assertSame( 1, $fired );
		$this->assertMatchesRegularExpression( '/class="wrap b8-wrap woocommerce"/', $html );
		$this->assertStringContainsString( 'name="wcmmq_min_qty"', $html );
		$this->assertStringContainsString( 'Documentation', $html );
		$this->assertStringContainsString( 'Premium Features', $html );
		$this->assertSame( array( 'wrap', 'woocommerce' ), apply_filters( 'wc_min_max_quantities_settings_wrap_classes', array( 'wrap' ) ) );
		ob_start();
		do_action( 'wc_min_max_quantities_settings_nav_extras', array() );
		$this->assertStringContainsString( 'min-max-quantities-for-woocommerce', ob_get_clean() );
	}

	// Tests: the premium card is hidden once Pro is active.
	// Breaks: the Pro check removed.
	// Why: paying customers must not see an upsell.
	public function testThePremiumCardIsHiddenWithPro(): void {
		$this->as_admin();
		update_option( 'active_plugins', array( 'wc-min-max-quantities-pro/wc-min-max-quantities-pro.php' ) );

		ob_start();
		$this->screen->render();
		$this->assertStringNotContainsString( 'Premium Features', ob_get_clean() );
	}
}

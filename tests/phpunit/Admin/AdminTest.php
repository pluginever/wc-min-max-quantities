<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Admin;
use PluginEver\MinMaxQuantities\Admin\Menu;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the admin component.
 */
class AdminTest extends TestCase {

	/**
	 * Plugin screen id.
	 *
	 * @var string
	 */
	private string $screen_id = 'woocommerce_page_wc-min-max-quantities';

	/**
	 * Register the admin component and pin the plugin screen id.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		// Core and WooCommerce callbacks on this hook need a full admin request; only ours runs here.
		remove_all_actions( 'admin_enqueue_scripts' );
		remove_all_actions( 'admin_init' );
		$this->boot_component( Admin::class );
		$this->boot_component( Menu::class );
		add_filter( 'wc_min_max_quantities_screen_ids', fn() => array( $this->screen_id ) );
	}

	/**
	 * Reset the screen.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		set_current_screen( 'front' );
		wp_dequeue_style( 'wcmmq-admin' );
		parent::tearDown();
	}

	// Tests: the admin stylesheet is not enqueued on an admin screen that is not ours.
	// Breaks: enqueue_scripts loads on every screen.
	// Why: our styles have no business on the dashboard or other plugins' screens.
	public function testTheAdminStylesheetStaysOffOtherScreens(): void {
		do_action( 'admin_enqueue_scripts', 'index.php' );

		$this->assertFalse( wp_style_is( 'wcmmq-admin', 'enqueued' ) );
	}

	// Tests: the admin stylesheet is enqueued on the plugin's own screen.
	// Breaks: enqueue_scripts unhooked or the stylesheet handle renamed.
	// Why: the settings screen would lose its layout.
	public function testTheAdminStylesheetLoadsOnThePluginScreen(): void {
		set_current_screen( $this->screen_id );
		do_action( 'admin_enqueue_scripts', $this->screen_id );

		$this->assertTrue( wp_style_is( 'wcmmq-admin', 'enqueued' ) );
	}

	// Tests: an administrator with Pro 1.x active is asked once to update it, and not when Pro adds its limits service.
	// Breaks: the notice dropped, or shown with the current Pro or without Pro.
	// Why: the settings tabs of Pro 1.x are gone, and nothing else tells its owner where they went.
	public function testOldProIsAskedToUpdate(): void {
		$this->as_admin();
		$this->queued_notices();

		do_action( 'admin_init' );
		$this->assertNotContains( 'wcmmq_update_pro', $this->queued_notices() );

		update_option( 'active_plugins', array( 'wc-min-max-quantities-pro/wc-min-max-quantities-pro.php' ) );
		do_action( 'admin_init' );
		$this->assertContains( 'wcmmq_update_pro', $this->queued_notices() );

		$this->dismiss_notice( 'wcmmq_update_pro' );
		do_action( 'admin_init' );
		$this->assertNotContains( 'wcmmq_update_pro', $this->queued_notices() );
	}

	// Tests: a shop manager can read the notices, and is not asked to update Pro.
	// Breaks: the notices going back to administrators only, or the update notice losing its own capability.
	// Why: the plugin screen is open to shop managers, and its notices request would be refused.
	public function testAShopManagerReadsTheNoticesWithoutTheUpdateNotice(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		update_option( 'active_plugins', array( 'wc-min-max-quantities-pro/wc-min-max-quantities-pro.php' ) );
		do_action( 'admin_init' );
		$response = rest_do_request( '/wcmmq/v1/notices' );

		$this->assertSame( 200, $response->get_status() );
		$this->assertNotContains( 'wcmmq_update_pro', array_column( $response->get_data(), 'id' ) );
	}

	// Tests: the Accounting screen is offered to an administrator, and not to a shop manager.
	// Breaks: the install_plugins check is dropped from get_admin_vars.
	// Why: a shop manager would get an install button that WordPress refuses.
	public function testTheAccountingScreenNeedsPermissionToInstallPlugins(): void {
		$this->as_admin();
		if ( is_multisite() ) {
			grant_super_admin( get_current_user_id() );
		}
		$this->assertTrue( $this->admin_vars()['canInstallAccounting'] );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->assertFalse( $this->admin_vars()['canInstallAccounting'] );
	}

	// Tests: the Accounting screen is gone once the plugin is on the site, active or not.
	// Breaks: plugin_exists swapped for plugin_active.
	// Why: a site that has the plugin should not be offered it again.
	public function testTheAccountingScreenIsGoneOnceThePluginIsInstalled(): void {
		$this->as_admin();
		wp_cache_set( 'plugins', array( '' => array( 'wp-ever-accounting/wp-ever-accounting.php' => array() ) ), 'plugins' );

		$this->assertFalse( $this->admin_vars()['canInstallAccounting'] );
	}

	/**
	 * The data printed for the admin app.
	 *
	 * @return array<string, mixed>
	 */
	private function admin_vars(): array {
		$vars = array();
		$read = static function ( array $data ) use ( &$vars ): array {
			$vars = $data;
			return $data;
		};
		add_filter( 'wc_min_max_quantities_admin_vars', $read );
		do_action( 'admin_enqueue_scripts', $this->screen_id );
		remove_filter( 'wc_min_max_quantities_admin_vars', $read );

		return $vars;
	}
}

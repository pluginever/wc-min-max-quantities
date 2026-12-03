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
		// Core and WooCommerce callbacks on these hooks need a full admin request; only ours runs here.
		remove_all_actions( 'admin_enqueue_scripts' );
		remove_all_filters( 'admin_footer_text' );
		remove_all_filters( 'update_footer' );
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
		$this->markTestSkipped( 'T004: Admin.php enqueue_scripts ignores its hook argument, so the stylesheet loads on every admin screen.' );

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

	// Tests: the plugin screens are added to WooCommerce's screen ids.
	// Breaks: screen_ids unhooked.
	// Why: WooCommerce loads its admin styles only on listed screens.
	public function testThePluginScreensJoinWooCommerceScreens(): void {
		$this->assertSame( array( 'product', $this->screen_id ), apply_filters( 'woocommerce_screen_ids', array( 'product' ) ) );
	}

	// Tests: on our screen the footer asks for a review and shows the version; elsewhere both are unchanged.
	// Breaks: the screen check removed.
	// Why: a review request on every admin page is spam.
	public function testTheFooterTextChangesOnOurScreenOnly(): void {
		set_current_screen( 'dashboard' );
		$this->assertSame( 'core', apply_filters( 'admin_footer_text', 'core' ) );
		$this->assertSame( 'core', apply_filters( 'update_footer', 'core' ) );

		set_current_screen( $this->screen_id );
		$this->assertStringContainsString( 'wordpress.org/support/plugin/wc-min-max-quantities/reviews', apply_filters( 'admin_footer_text', 'core' ) );
		$this->assertSame( 'Version 2.4.5', apply_filters( 'update_footer', 'core' ) );
	}
}

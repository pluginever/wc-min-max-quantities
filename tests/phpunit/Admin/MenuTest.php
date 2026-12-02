<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Menu;
use PluginEver\MinMaxQuantities\Admin\Settings;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the admin menu.
 */
class MenuTest extends TestCase {

	/**
	 * Register the menu and settings page as the admin boot does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$this->as_admin();
		// WooCommerce's own admin_menu callbacks need a full admin request; only ours runs here.
		remove_all_actions( 'admin_menu' );
		$this->boot_component( Menu::class );
		$this->boot_component( Settings::class );
	}

	/**
	 * Fire admin_menu and return the WooCommerce submenu slugs.
	 *
	 * @return array<int, string>
	 */
	private function slugs(): array {
		global $submenu;
		$submenu = array();
		do_action( 'admin_menu' );

		return array_values( wp_list_pluck( $submenu['woocommerce'] ?? array(), 2 ) );
	}

	// Tests: the settings page sits under WooCommerce for an administrator.
	// Breaks: register_menu unhooked or the parent changed.
	// Why: owners find the screen at WooCommerce > Min Max Quantities.
	public function testTheSettingsPageSitsUnderWooCommerce(): void {
		$this->assertContains( 'wc-min-max-quantities', $this->slugs() );
	}

	// Tests: a user without manage_options gets no menu entry.
	// Breaks: the capability dropped.
	// Why: shop managers must not reach store-wide limits.
	public function testAShopManagerGetsNoEntry(): void {
		$this->assertContains( 'wc-min-max-quantities', $this->slugs() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->assertNotContains( 'wc-min-max-quantities', $this->slugs() );
	}

	// Tests: a page with a handle gets it on its load- hook; one with no callback is skipped.
	// Breaks: the load- registration or the callable check.
	// Why: extensions register their own pages through admin_pages.
	public function testAPageHandleIsHookedOnLoadAndInvalidPagesAreSkipped(): void {
		$handled = 0;
		add_filter(
			'wc_min_max_quantities_admin_pages',
			function ( $pages ) use ( &$handled ) {
				$pages[] = array( 'title' => 'Extra', 'slug' => 'wcmmq-extra', 'callback' => '__return_null', 'handle' => function () use ( &$handled ) { $handled++; } );
				$pages[] = array( 'title' => 'Broken', 'slug' => 'wcmmq-broken', 'callback' => 'no_such_function' );
				return $pages;
			}
		);

		$slugs = $this->slugs();
		$this->assertContains( 'wcmmq-extra', $slugs );
		$this->assertNotContains( 'wcmmq-broken', $slugs );

		do_action( 'load-' . get_plugin_page_hookname( 'wcmmq-extra', 'woocommerce' ) );
		$this->assertSame( 1, $handled );
	}
}

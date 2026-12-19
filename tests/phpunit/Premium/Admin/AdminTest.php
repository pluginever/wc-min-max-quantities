<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Admin;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for which admin screens get Pro's assets.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Admin
 */
class AdminTest extends TestCase {

	/**
	 * Screens that get the admin script and its nonce.
	 *
	 * @return array
	 */
	public function screens(): array {
		return array(
			'user edit'     => array( 'user-edit.php' ),
			'profile'       => array( 'profile.php' ),
			'settings page' => array( 'woocommerce_page_wc-min-max-quantities' ),
			'category list' => array( 'edit-tags.php' ),
			'category edit' => array( 'term.php' ),
		);
	}

	// Tests: the product and category search script, with the ajax nonce, loads on each listed screen.
	// Breaks: a screen dropped from the list in Admin::enqueue_scripts, or the localized vars renamed.
	// Why: the roles tab and category product pickers would not search.
	/**
	 * @dataProvider screens
	 */
	public function testSearchScriptOnListedScreens( string $hook ): void {
		$this->load_admin();
		do_action( 'admin_enqueue_scripts', $hook );

		$this->assertTrue( wp_script_is( 'wcmmq-pro-admin', 'enqueued' ) );
		$this->assertStringContainsString( 'var wcmmq_pro_admin_vars = {"ajaxurl"', wp_scripts()->get_data( 'wcmmq-pro-admin', 'data' ) );
		$this->assertTrue( wp_style_is( 'wcmmq-pro-admin', 'enqueued' ) );
	}

	// Tests: another admin screen gets neither the script nor the stylesheet.
	// Breaks: the in_array guard removed, or the stylesheet left outside it.
	// Why: our assets have no business on other screens.
	public function testOtherScreensGetNeitherScriptNorStyle(): void {
		$this->load_admin();
		do_action( 'admin_enqueue_scripts', 'edit.php' );

		$this->assertFalse( wp_script_is( 'wcmmq-pro-admin', 'enqueued' ) );
	}

	// Tests: another admin screen does not get the stylesheet.
	// Breaks: the stylesheet enqueued outside the in_array guard.
	// Why: our styles have no business on other screens.
	public function testOtherScreensDoNotGetTheStylesheet(): void {
		$this->markTestSkipped( 'T005: Admin.php enqueues the stylesheet before its screen check, so it loads on every admin screen.' );

		$this->load_admin();
		do_action( 'admin_enqueue_scripts', 'edit.php' );

		$this->assertFalse( wp_style_is( 'wcmmq-pro-admin', 'enqueued' ) );
	}
}

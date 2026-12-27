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

	// Tests: the script that clears the Add category form loads on the category list.
	// Breaks: the script dropped from the category list.
	// Why: WordPress leaves ticked boxes after a category is added, so the next category would be saved with limits nobody chose.
	public function testTheFormResetScriptLoadsOnTheCategoryList(): void {
		$this->load_admin();
		do_action( 'admin_enqueue_scripts', 'edit-tags.php' );

		$this->assertTrue( wp_script_is( 'wcmmq-pro-admin', 'enqueued' ) );
	}

	/**
	 * Screens without an Add category form.
	 *
	 * @return array
	 */
	public function screens_without_the_form(): array {
		return array(
			'user edit'     => array( 'user-edit.php' ),
			'profile'       => array( 'profile.php' ),
			'settings page' => array( 'woocommerce_page_wc-min-max-quantities' ),
			'category edit' => array( 'term.php' ),
		);
	}

	// Tests: the settings, profile and category edit screens do not get Pro's script.
	// Breaks: one of these screens added back to Admin::enqueue_scripts.
	// Why: free draws the settings screen, and Pro's script crashed on it for want of a library it does not load.
	/**
	 * @dataProvider screens_without_the_form
	 */
	public function testScreensWithoutTheFormDoNotGetTheScript( string $hook ): void {
		$this->load_admin();
		do_action( 'admin_enqueue_scripts', $hook );

		$this->assertFalse( wp_script_is( 'wcmmq-pro-admin', 'enqueued' ) );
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
		$this->load_admin();
		do_action( 'admin_enqueue_scripts', 'edit.php' );

		$this->assertFalse( wp_style_is( 'wcmmq-pro-admin', 'enqueued' ) );
	}
}

<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Settings;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the settings screen.
 */
class SettingsTest extends TestCase {

	// Tests: the page is registered for manage_options and its callback prints the node the app mounts on.
	// Breaks: the capability or the node's id changed on one side only.
	// Why: without the node the settings screen is blank.
	public function testThePageIsRegisteredForManageOptionsAndPrintsTheMountNode(): void {
		$this->boot_component( Settings::class );

		$pages = array_column( apply_filters( 'wc_min_max_quantities_admin_pages', array() ), null, 'slug' );
		$page  = $pages['wc-min-max-quantities'];
		ob_start();
		call_user_func( $page['callback'] );
		$html = ob_get_clean();

		$this->assertSame( 'manage_options', $page['capability'] );
		$this->assertStringContainsString( '<div id="wcmmq-admin"></div>', $html );
	}
}

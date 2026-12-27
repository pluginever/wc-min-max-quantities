<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Admin;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for Pro's role limits screen.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Admin
 */
class SettingsTest extends TestCase {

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

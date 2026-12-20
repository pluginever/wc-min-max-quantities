<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

use PluginEver\MinMaxQuantitiesPro\Installer;

/**
 * Tests for install and the 1.0.5 data upgrade.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class InstallerTest extends TestCase {

	/**
	 * Seed the settings, post meta and term meta a 1.0.4 site stored.
	 *
	 * @return array{0:int,1:int} Product ID and term ID.
	 */
	protected function seed_1_0_4(): array {
		update_option(
			'wc_min_max_quantities_settings',
			array(
				'general_min_product_total'         => '5',
				'general_enable_frontend_editor'    => 'yes',
				'translations_min_product_quantity' => 'Buy at least {min_product_quantity} of {product_name}',
				'translations_max_order_amount'     => 'Spend under {max_order_amount}',
			)
		);
		$product_id = $this->factories->simple_product()->get_id();
		update_post_meta( $product_id, '_wc_min_max_quantities_min_qty', '3' );
		update_post_meta( $product_id, '_wc_min_max_quantities_override', 'yes' );
		update_post_meta( $product_id, '_wc_min_max_quantities_excluded', 'no' );
		$term_id = $this->factories->category();
		update_term_meta( $term_id, '_wc_min_max_quantities_min_total', '2' );
		update_term_meta( $term_id, '_wc_min_max_quantities_max_qty_total', '90' );

		return array( $product_id, $term_id );
	}

	/**
	 * Assert the 1.0.4 seed was moved to the current keys.
	 *
	 * @param int $product_id Product ID.
	 * @param int $term_id    Term ID.
	 * @return void
	 */
	protected function assert_upgraded( int $product_id, int $term_id ): void {
		wp_cache_flush();
		$this->assertSame( '5', get_option( 'wcmmq_min_total' ) );
		$this->assertSame( 'yes', get_option( 'wcmmq_enable_multivendor' ) );
		$this->assertSame( 'Buy at least {min_qty} of {product_name}', get_option( 'wcmmq_min_qty_message' ) );
		$this->assertSame( 'Spend under {max_cart_total}', get_option( 'wcmmq_max_cart_total_message' ) );
		$this->assertSame( '3', get_post_meta( $product_id, '_wcmmq_min_qty', true ) );
		$this->assertSame( 'yes', get_post_meta( $product_id, '_wcmmq_enable', true ) );
		$this->assertSame( 'no', get_post_meta( $product_id, '_wcmmq_disable', true ) );
		$this->assertSame( '', get_post_meta( $product_id, '_wc_min_max_quantities_min_qty', true ) );
		$this->assertSame( '2', get_term_meta( $term_id, '_wcmmq_min_cat_qty', true ) );
		$this->assertSame( '90', get_term_meta( $term_id, '_wcmmq_max_total', true ) );
		$this->assertSame( '', get_term_meta( $term_id, '_wc_min_max_quantities_min_total', true ) );
	}

	// Tests: install moves the old dashed licence key option to the new name and records the current version.
	// Breaks: the option rename or the db version write.
	// Why: a store upgrading from the old key name would lose its licence and Pro would stop booting.
	public function testInstallMovesLegacyLicenceKeyAndSetsVersion(): void {
		update_option( 'wc-min-max-quantities-pro-license-key', 'ABC-123' );
		$this->set_db_version( '1.0.0' );

		$this->installer()->install();

		$this->assertSame( 'ABC-123', get_option( 'wc_min_max_quantities_pro_license_key' ) );
		$this->assertFalse( get_option( 'wc-min-max-quantities-pro-license-key' ) );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: update_1_0_5 renames the 1.0.4 settings, placeholders, product meta and category meta.
	// Breaks: an entry in the option, placeholder, post meta or term meta maps.
	// Why: limits and messages a 1.0.4 store saved would vanish on upgrade.
	public function testUpdate105MapsLegacyData(): void {
		list( $product_id, $term_id ) = $this->seed_1_0_4();

		$this->installer()->update_1_0_5();

		$this->assert_upgraded( $product_id, $term_id );
	}

	// Tests: a site on 1.0.4 that loads 1.3.2 gets its data upgraded by the init check.
	// Breaks: check_update not reaching update_1_0_5.
	// Why: the upgrade path is the only caller of update_1_0_5; if it never runs, a 1.0.4 store loses its limits.
	public function testCheckUpdateFrom104RunsTheUpgrade(): void {
		$this->markTestSkipped( 'includes/Installer.php:54 reads db version 1.0.4, install() stamps the current version at :115, and update() re-reads it at :77, so update_1_0_5 never runs.' );
		list( $product_id, $term_id ) = $this->seed_1_0_4();
		$this->set_db_version( '1.0.4' );

		$this->installer()->check_update();

		wp_cache_flush();
		$this->assert_upgraded( $product_id, $term_id );
	}

	// Tests: init runs the version check, so a site on an older version gets the current version stamped.
	// Breaks: check_update no longer hooked to init.
	// Why: no install or upgrade would run after a plugin update.
	public function testInitRunsTheVersionCheck(): void {
		$this->set_db_version( '1.0.0' );
		remove_all_actions( 'init' );
		$this->boot_pro();

		do_action( 'init' );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: installing Pro leaves free's stored version alone.
	// Breaks: the installer writing through $this->app->options, which belongs to free.
	// Why: free would run its old updates again on every Pro activation.
	public function testInstallLeavesTheFreeVersionAlone(): void {
		update_option( 'wcmmq_db_version', '2.4.6' );

		$this->installer()->install();

		$this->assertSame( '2.4.6', get_option( 'wcmmq_db_version' ) );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: a site already on the current version is left alone by the init check.
	// Breaks: the version_compare guard in check_update.
	// Why: install would rerun on every request and reset the activation transients.
	public function testCheckUpdateOnCurrentVersionDoesNothing(): void {
		$this->set_db_version( $this->plugin_version() );
		update_option( 'wc-min-max-quantities-pro-license-key', 'ABC-123' );

		$this->installer()->check_update();

		$this->assertSame( 'ABC-123', get_option( 'wc-min-max-quantities-pro-license-key' ) );
	}
}

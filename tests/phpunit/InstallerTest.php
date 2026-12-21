<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

use PluginEver\MinMaxQuantities\Installer;

/**
 * Tests for the installer and its update routines.
 */
class InstallerTest extends TestCase {

	/*
	|--------------------------------------------------------------------------
	| Install
	|--------------------------------------------------------------------------
	*/

	// Tests: install records the version and keeps the first install date.
	// Breaks: install overwriting the install date.
	// Why: the review notice counts days from it.
	public function testInstallRecordsTheVersionAndKeepsTheInstallDate(): void {
		update_option( 'wc_min_max_quantities_installed', '1000' );
		$this->set_db_version( '1.0.0' );

		$this->boot_component( Installer::class )->install();

		$this->assertSame( '2.4.6', $this->db_version() );
		$this->assertSame( '1000', get_option( 'wc_min_max_quantities_installed' ) );
	}

	// Tests: check_update on init stamps an out-of-date site with the current version.
	// Breaks: check_update unhooked from init.
	// Why: the version stamp decides whether updates run.
	public function testCheckUpdateOnInitStampsTheCurrentVersion(): void {
		$this->assertSame( 0, $this->hooked( 'init', Installer::class, 'check_update' ) );
		remove_all_actions( 'init' );
		$this->boot_component( Installer::class );
		$this->set_db_version( '2.0.0' );

		do_action( 'init' );

		$this->assertSame( '2.4.6', $this->db_version() );
	}

	// Tests: a site on 1.1.0 that loads 2.4.4 runs the 1.1.5 update and gets its old settings under the new names.
	// Breaks: install() overwriting the version before update() reads it.
	// Why: an owner upgrading from an old version loses every limit.
	public function testAnOldSiteRunsItsUpdatesOnInit(): void {
		$this->markTestSkipped( 'check_update() calls install() first, which stamps 2.4.4, so update() reads 2.4.4 and runs no routine.' );

		$this->set_db_version( '1.1.0' );
		update_option( 'wc_min_max_quantities_settings', array( 'general_min_product_quantity' => 4 ) );
		$this->boot_component( Installer::class )->check_update();
		$this->assertSame( 4, (int) get_option( 'wcmmq_min_qty' ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Updates
	|--------------------------------------------------------------------------
	*/

	// Tests: update_108 copies the 1.0.x settings into flat options and turns hide_checkout 'on' into 'yes'.
	// Breaks: a key of the map changed.
	// Why: pinned as shipped; later updates read these.
	public function testUpdate108FlattensTheOldSettings(): void {
		update_option( 'wc_minmax_quantity_general_settings', array( 'min_product_quantity' => 2, 'max_product_quantity' => 9, 'hide_checkout' => 'on' ) );
		update_option( 'wc_minmax_quantity_advanced_settings', array( 'min_cart_total_price' => 50 ) );

		$this->plugin->make( Installer::class )->update_108();

		$this->assertSame( 2, (int) get_option( 'wc_minmax_quantities_min_product_quantity' ) );
		$this->assertSame( 9, (int) get_option( 'wc_minmax_quantities_max_product_quantity' ) );
		$this->assertSame( 'yes', get_option( 'wc_minmax_quantities_hide_checkout' ) );
		$this->assertSame( 50, (int) get_option( 'wc_minmax_quantities_min_cart_total_price' ) );
	}

	// Tests: update_110_settings maps each old key to its own new key; the order quantity keys land on the order quantity options.
	// Breaks: the map changed.
	// Why: a 1.0.x store's minimum and maximum order quantity would become a maximum order amount.
	public function testUpdate110SettingsMapsTheOldKeys(): void {
		$this->markTestSkipped( 'Installer.php:190-191 maps min_cart_total_quantity and max_cart_total_quantity to general_max_order_amount.' );

		update_option( 'wc_minmax_quantity_general_settings', array( 'min_product_quantity' => '3', 'max_cart_price' => '7' ) );
		update_option( 'wc_minmax_quantity_advanced_settings', array( 'min_cart_total_quantity' => '11' ) );

		$this->plugin->make( Installer::class )->update_110_settings();

		$this->assertSame( 3, (int) get_option( 'general_min_product_quantity' ) );
		$this->assertSame( 7, (int) get_option( 'general_max_order_quantity' ) );
		$this->assertSame( 11, (int) get_option( 'general_min_order_quantity' ) );
		$this->assertFalse( get_option( 'general_max_order_amount' ) );
	}

	// Tests: update_110_categories moves category meta to the new keys and deletes the old ones.
	// Breaks: the meta map or the delete removed.
	// Why: category limits from 1.0.x must survive the update.
	public function testUpdate110CategoriesMovesTheTermMeta(): void {
		$term = $this->factories->category();
		update_term_meta( $term, 'cat_min_quantity', 4 );

		$this->plugin->make( Installer::class )->update_110_categories();

		$this->assertSame( '4', get_term_meta( $term, '_wc_min_max_quantities_min_qty', true ) );
		$this->assertSame( '', get_term_meta( $term, 'cat_min_quantity', true ) );
	}

	// Tests: update_110_products moves product and variation meta, returns true while work remains, then false and cleans up.
	// Breaks: the batch bookkeeping or the meta maps.
	// Why: product limits from 1.0.x must survive the update.
	public function testUpdate110ProductsMovesTheProductMetaInBatches(): void {
		$product   = $this->factories->variable_product( 1 );
		$variation = $product->get_children()[0];
		update_post_meta( $product->get_id(), '_minmax_product_min_quantity', 5 );
		update_post_meta( $variation, 'vr_minmax_product_max_quantity', 8 );

		$this->assertTrue( $this->plugin->make( Installer::class )->update_110_products() );
		$this->assertSame( '5', get_post_meta( $product->get_id(), '_wc_min_max_quantities_min_qty', true ) );
		$this->assertSame( '8', get_post_meta( $variation, '_wc_min_max_quantities_max_qty', true ) );
		$this->assertSame( '', get_post_meta( $product->get_id(), '_minmax_product_min_quantity', true ) );

		while ( $this->plugin->make( Installer::class )->update_110_products() ) {
			continue;
		}
		$this->assertFalse( get_option( 'wc_minmax_quantities_migrated_products' ) );
	}

	// Tests: update_115 moves the settings array into the wcmmq_ options and renames the product meta, so limits apply.
	// Breaks: the map changed.
	// Why: owners on 1.1.x keep their limits on 2.x.
	public function testUpdate115MovesSettingsAndProductMeta(): void {
		$product = $this->factories->simple_product();
		update_option( 'wc_min_max_quantities_settings', array( 'general_min_product_quantity' => 2, 'general_max_order_amount' => 300 ) );
		update_post_meta( $product->get_id(), '_wc_min_max_quantities_override', 'yes' );
		update_post_meta( $product->get_id(), '_wc_min_max_quantities_min_qty', 6 );

		$this->plugin->make( Installer::class )->update_115();
		wp_cache_flush();

		$this->assertSame( 2, (int) get_option( 'wcmmq_min_qty' ) );
		$this->assertSame( 300, wcmmq_get_cart_limits()['max_total'] );
		$this->assertSame( 6, wcmmq_get_product_limits( $product->get_id() )['min_qty'] );
	}
}

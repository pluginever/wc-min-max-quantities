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

	// Tests: install records the version on a new site and keeps the first install date.
	// Breaks: install overwriting the install date.
	// Why: the review notice counts days from it.
	public function testInstallRecordsTheVersionAndKeepsTheInstallDate(): void {
		update_option( 'wc_min_max_quantities_installed', '1000' );
		$this->plugin->options->delete( 'db_version' );

		$this->boot_component( Installer::class )->install();

		$this->assertSame( WCMMQ_VERSION, $this->db_version() );
		$this->assertSame( '1000', get_option( 'wc_min_max_quantities_installed' ) );
	}

	// Tests: activating the plugin on a site with an older version keeps the stored version.
	// Breaks: install overwriting the stored version.
	// Why: the updates would look done, and the owner loses every limit.
	public function testInstallKeepsTheStoredVersionOfAnOldSite(): void {
		$this->set_db_version( '1.0.0' );

		$this->boot_component( Installer::class )->install();

		$this->assertSame( '1.0.0', $this->db_version() );
	}

	// Tests: check_update on init stamps an out-of-date site with the current version.
	// Breaks: check_update unhooked from init.
	// Why: the version stamp decides whether updates run.
	public function testCheckUpdateOnInitStampsTheCurrentVersion(): void {
		$this->assertSame( 10, $this->hooked( 'init', Installer::class, 'check_update' ) );
		remove_all_actions( 'init' );
		$this->boot_component( Installer::class );
		$this->set_db_version( '2.0.0' );

		do_action( 'init' );

		$this->assertSame( WCMMQ_VERSION, $this->db_version() );
	}

	// Tests: a site on 1.1.0 that loads 2.4.4 runs the 1.1.5 update and gets its old settings under the new names.
	// Breaks: install() overwriting the version before update() reads it.
	// Why: an owner upgrading from an old version loses every limit.
	public function testAnOldSiteRunsItsUpdatesOnInit(): void {
		$this->set_db_version( '1.1.0' );
		update_option( 'wc_min_max_quantities_settings', array( 'general_min_product_quantity' => 4 ) );
		$this->boot_component( Installer::class )->check_update();
		$this->assertSame( 4, (int) get_option( 'wcmmq_min_qty' ) );
	}

	// Tests: the store-wide limits of a site on 1.0.8 are in the current options once every update has run.
	// Breaks: update_110_settings writing where update_115 does not read.
	// Why: the store would sell without its limits, and nothing would say so.
	public function testAStoreOn108KeepsItsStoreWideLimits(): void {
		update_option( 'wc_minmax_quantity_general_settings', array( 'min_product_quantity' => '3', 'max_product_quantity' => '9' ) );
		update_option( 'wc_minmax_quantity_advanced_settings', array( 'min_cart_total_price' => '50' ) );
		$this->set_db_version( '1.0.8' );
		$installer = $this->boot_component( Installer::class );

		for ( $i = 0; $i < 20 && WCMMQ_VERSION !== $this->db_version(); $i++ ) {
			$installer->check_update();
		}

		$this->assertSame( array( '3', '9', '50' ), array_map( 'strval', array_map( 'get_option', array( 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_min_cart_total' ) ) ) );
	}

	// Tests: a store on 1.0.x, which saved no version, keeps its limits, whichever settings tab was saved.
	// Breaks: install() stamping the current version on a store that holds the old settings.
	// Why: the updates would be skipped and the store would sell without its limits.
	public function testAStoreThatNeverSavedAVersionKeepsItsLimits(): void {
		foreach ( array( 'general' => array( 'min_product_quantity', 'wcmmq_min_qty' ), 'advanced' => array( 'max_cart_total_quantity', 'wcmmq_max_cart_qty' ) ) as $tab => list( $old, $new ) ) {
			$this->plugin->options->delete( 'db_version' );
			update_option( "wc_minmax_quantity_{$tab}_settings", array( $old => '3' ) );
			$installer = $this->boot_component( Installer::class );

			$installer->install();
			for ( $i = 0; $i < 20 && WCMMQ_VERSION !== $this->db_version(); $i++ ) {
				$installer->check_update();
			}

			$this->assertSame( '3', (string) get_option( $new ) );
			delete_option( "wc_minmax_quantity_{$tab}_settings" );
		}
	}

	// Tests: a site on 1.0.8 keeps its version until every product is moved, then finishes on the current version.
	// Breaks: stamping the version while batches remain.
	// Why: the products after the first batch would lose their limits.
	public function testTheVersionWaitsForEveryProductBatch(): void {
		$products = array();
		for ( $i = 0; $i < 6; $i++ ) {
			$products[] = $this->factories->simple_product()->get_id();
			update_post_meta( $products[ $i ], '_minmax_product_min_quantity', 5 );
		}
		$this->set_db_version( '1.0.8' );
		$installer = $this->boot_component( Installer::class );

		$installer->check_update();
		$this->assertSame( '1.0.8', $this->db_version() );
		foreach ( $products as $product_id ) {
			$this->assertSame( '5', get_post_meta( $product_id, '_wc_min_max_quantities_min_qty', true ), 'One batch must move more than five products.' );
		}

		for ( $i = 0; $i < 20 && WCMMQ_VERSION !== $this->db_version(); $i++ ) {
			$installer->check_update();
		}

		$this->assertSame( WCMMQ_VERSION, $this->db_version() );
		foreach ( $products as $product_id ) {
			$this->assertSame( '5', get_post_meta( $product_id, '_wcmmq_min_qty', true ) );
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Updates
	|--------------------------------------------------------------------------
	*/

	// Tests: update_110_settings maps each old key to its own new key; a price limit stays a price limit.
	// Breaks: the map changed.
	// Why: a maximum price of 7 for each product would become a maximum of 7 items per order.
	public function testUpdate110SettingsMapsTheOldKeys(): void {
		update_option( 'wc_minmax_quantity_general_settings', array( 'min_product_quantity' => '3', 'max_cart_price' => '7' ) );
		update_option( 'wc_minmax_quantity_advanced_settings', array( 'min_cart_total_quantity' => '11' ) );

		$this->plugin->make( Installer::class )->update_110_settings();

		$this->assertSame(
			array( 'general_min_product_quantity' => 3, 'general_max_product_total' => 7, 'general_min_order_quantity' => 11 ),
			get_option( 'wc_min_max_quantities_settings' )
		);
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
		$this->assertSame( 300.0, wcmmq_get_cart_limits()['max_total'] );
		$this->assertSame( 6, wcmmq_get_product_limits( $product->get_id() )['min_qty'] );
	}
}

<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

/**
 * Tests for the uninstall cleanup.
 */
class UninstallTest extends TestCase {

	// Tests: with Uninstall switched on, the category limits go with the product limits and the settings.
	// Breaks: the term meta cleanup dropped from uninstall.php.
	// Why: the setting says it deletes every limit, and the category limits stayed in the database.
	public function testUninstallDeletesEveryLimit(): void {
		$product_id  = $this->factories->simple_product()->get_id();
		$category_id = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
		$this->set_global_limits( array( 'min_qty' => 2, 'delete_data' => 'yes' ) );
		$this->set_product_limits( $product_id, array( 'min_qty' => 3 ) );
		update_term_meta( $category_id, '_wcmmq_max_cat_qty', 5 );

		defined( 'WP_UNINSTALL_PLUGIN' ) || define( 'WP_UNINSTALL_PLUGIN', 'wc-min-max-quantities/wc-min-max-quantities.php' );
		include dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_option( 'wcmmq_min_qty' ) );
		$this->assertSame( '', get_post_meta( $product_id, '_wcmmq_min_qty', true ) );
		$this->assertSame( '', get_term_meta( $category_id, '_wcmmq_max_cat_qty', true ) );
	}
}

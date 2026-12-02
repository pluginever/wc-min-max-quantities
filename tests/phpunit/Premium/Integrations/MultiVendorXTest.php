<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Integrations;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for the MultiVendorX vendor product form.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Integrations
 */
class MultiVendorXTest extends TestCase {

	/**
	 * Turn multi vendor support on and load Pro as a request does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		update_option( 'wcmmq_enable_multivendor', 'yes' );
		do_action( 'wc_min_max_quantities_loaded' );
	}

	// Tests: the vendor pricing panel prints the rule switch and limits with the saved values.
	// Breaks: add_product_options or the meta it reads.
	// Why: vendors could not set limits, or would see blanks and wipe them on save.
	public function testVendorFormFields(): void {
		$product_id = $this->factories->simple_product()->get_id();
		update_post_meta( $product_id, '_wcmmq_enable', 'yes' );
		update_post_meta( $product_id, '_wcmmq_min_total', '15' );

		$html = $this->output( static function () use ( $product_id ) {
			do_action( 'mvx_frontend_dashboard_product_options_pricing', $product_id );
		} );

		$this->assertMatchesRegularExpression( '/name="_wcmmq_enable"[^>]*checked=\'checked\'/', $html );
		$this->assertStringContainsString( 'name="_wcmmq_min_total" id="_wcmmq_min_total" value="15"', $html );
		foreach ( array( 'min_qty', 'max_qty', 'max_total', 'step' ) as $key ) {
			$this->assertStringContainsString( 'name="_wcmmq_' . $key . '"', $html );
		}
	}

	// Tests: a vendor save stores the limits as floats on the product object and the switch as yes or no.
	// Breaks: save_product_options's fields or casts.
	// Why: limits a vendor sets would not stick.
	public function testVendorSave(): void {
		$product = $this->factories->simple_product();
		do_action( 'mvx_process_product_object', $product, array( '_wcmmq_max_qty' => '8', '_wcmmq_min_total' => '2.5' ) );

		wp_cache_flush();
		$this->assertSame( 'no', get_post_meta( $product->get_id(), '_wcmmq_enable', true ) );
		$this->assertSame( '8', get_post_meta( $product->get_id(), '_wcmmq_max_qty', true ) );
		$this->assertSame( '2.5', get_post_meta( $product->get_id(), '_wcmmq_min_total', true ) );
	}
}

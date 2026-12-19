<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Integrations;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for the WCFM Marketplace vendor product form.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Integrations
 */
class WCFMPTest extends TestCase {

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

	// Tests: the vendor pricing fields gain the rule switch, the limits with saved values, and allow combination.
	// Breaks: add_product_options, its field keys, or the meta it reads.
	// Why: vendors could not set limits, or would see blanks and wipe them on save.
	public function testVendorFormFields(): void {
		$product_id = $this->factories->simple_product()->get_id();
		update_post_meta( $product_id, '_wcmmq_enable', 'yes' );
		update_post_meta( $product_id, '_wcmmq_max_qty', '6' );

		$fields = apply_filters( 'wcfm_product_manage_fields_pricing', array( 'regular_price' => array() ), $product_id );

		$this->assertSame( array( 'regular_price', '_wcmmq_enable', '_wcmmq_min_qty', '_wcmmq_max_qty', '_wcmmq_min_total', '_wcmmq_max_total', '_wcmmq_step', '_wcmmq_allow_combination' ), array_keys( $fields ) );
		$this->assertSame( 'yes', $fields['_wcmmq_enable']['dfvalue'] );
		$this->assertSame( '6', $fields['_wcmmq_max_qty']['value'] );
	}

	// Tests: the vendor form prints the show/hide script for the limit fields.
	// Breaks: output_script or its hook.
	// Why: the limit fields would stay visible with the rule off, or hidden with it on.
	public function testVendorFormScript(): void {
		$html = $this->output( static function () {
			do_action( 'after_wcfm_products_manage_pricing_fields' );
		} );

		$this->assertStringContainsString( "$( '#_wcmmq_enable' ).on( 'change'", $html );
	}

	// Tests: a vendor save stores the limits as floats and the switches as yes or no.
	// Breaks: save_product_data's fields or casts.
	// Why: limits a vendor sets would not stick, or text would reach the meta.
	public function testVendorSave(): void {
		$product_id = $this->factories->simple_product()->get_id();
		do_action( 'after_wcfm_products_manage_meta_save', $product_id, array( '_wcmmq_enable' => 'yes', '_wcmmq_min_qty' => '2', '_wcmmq_step' => '3x' ) );

		wp_cache_flush();
		$this->assertSame( 'yes', get_post_meta( $product_id, '_wcmmq_enable', true ) );
		$this->assertSame( 'no', get_post_meta( $product_id, '_wcmmq_allow_combination', true ) );
		$this->assertSame( '2', get_post_meta( $product_id, '_wcmmq_min_qty', true ) );
		$this->assertSame( '3', get_post_meta( $product_id, '_wcmmq_step', true ) );
		$this->assertSame( '0', get_post_meta( $product_id, '_wcmmq_max_total', true ) );
	}
}

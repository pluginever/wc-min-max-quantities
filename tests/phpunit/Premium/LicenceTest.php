<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

/**
 * Tests for the licence gate in the main plugin file.
 *
 * Runs only through composer test:unlicensed, whose bootstrap grants no licence.
 *
 * @since   1.3.2
 * @group   unlicensed
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class LicenceTest extends TestCase {

	// Tests: with no valid licence, a Pro-only rule (a customer role limit) does not change the limits a shopper gets.
	// Breaks: the licence gate in the main file, or Pro hooking wc_min_max_quantities_product_limits before it.
	// Why: Pro features must stay off on a site that has not activated its licence.
	public function testUnlicensedProLimitsChangeNothing(): void {
		$this->assertNotFalse( getenv( 'WCMMQP_TESTS_UNLICENSED' ), 'Run with composer test:unlicensed.' );
		$this->assertFalse( $this->licence_is_valid() );
		$product = $this->factories->simple_product();
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12' ) );
		$this->factories->sign_in( 'customer' );

		$this->assertEquals( 0, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: with no valid licence, free's own add to cart and cart checks still enforce the store-wide minimum.
	// Breaks: Pro removing free's cart callbacks before the licence gate.
	// Why: an unlicensed site must keep working on free's limits, not lose them.
	public function testUnlicensedFreeCartChecksStillEnforce(): void {
		$this->assertFalse( $this->licence_is_valid() );
		update_option( 'wcmmq_min_qty', '3' );
		$product = $this->factories->simple_product();

		$this->assertFalse( $this->validate( $product->get_id(), 1 ) );
		wc_clear_notices();
		$this->add_to_cart( $product->get_id(), 1 );
		$this->assertCount( 1, $this->check_cart() );
	}
}

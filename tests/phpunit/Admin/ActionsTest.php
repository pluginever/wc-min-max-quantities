<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Actions;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for saving the product screen.
 */
class ActionsTest extends TestCase {

	/**
	 * Register the component as the admin boot does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->boot_component( Actions::class );
	}

	/**
	 * Submit the product form as WooCommerce does after its own nonce and capability checks.
	 *
	 * @param int                  $id   Product ID.
	 * @param array<string, mixed> $post Form values.
	 * @return \WC_Product
	 */
	private function submit( int $id, array $post ): \WC_Product {
		$_POST = $post;
		do_action( 'woocommerce_process_product_meta', $id, get_post( $id ) );

		return wc_get_product( $id );
	}

	// Tests: the limits and both boxes are saved, and the cart then uses them.
	// Breaks: save_product_meta unhooked or a meta key renamed.
	// Why: the product screen is where owners set per-product limits.
	public function testTheProductLimitsAreSavedAndApplied(): void {
		$product = $this->factories->simple_product();

		$saved = $this->submit( $product->get_id(), array( '_wcmmq_min_qty' => '2', '_wcmmq_max_qty' => '8', '_wcmmq_step' => '2', '_wcmmq_enable' => 'yes' ) );

		$this->assertEquals( array( 2, 8, 2 ), array( $saved->get_meta( '_wcmmq_min_qty' ), $saved->get_meta( '_wcmmq_max_qty' ), $saved->get_meta( '_wcmmq_step' ) ) );
		$this->assertSame( array( 'yes', 'no' ), array( $saved->get_meta( '_wcmmq_enable' ), $saved->get_meta( '_wcmmq_disable' ) ) );
		wp_cache_flush();
		$this->assertSame( 'product', wcmmq_get_product_limits( $product->get_id() )['rule'] );
	}

	// Tests: text becomes 0, decimals are kept, and an unticked box is saved as no.
	// Breaks: the floatval sanitising or the checkbox default.
	// Why: unticking Override Global must send the product back to the global rule.
	public function testValuesAreSanitisedAndUntickedBoxesSaveNo(): void {
		$product = $this->factories->simple_product();
		update_post_meta( $product->get_id(), '_wcmmq_enable', 'yes' );

		$saved = $this->submit( $product->get_id(), array( '_wcmmq_min_qty' => 'abc', '_wcmmq_max_qty' => '2.5' ) );

		$this->assertEquals( 0, $saved->get_meta( '_wcmmq_min_qty' ) );
		$this->assertEquals( 2.5, $saved->get_meta( '_wcmmq_max_qty' ) );
		$this->assertSame( 'no', $saved->get_meta( '_wcmmq_enable' ) );
	}

	// Tests: a negative quantity is refused.
	// Breaks: storing a negative limit as typed.
	// Why: a negative maximum silently means no maximum.
	public function testANegativeQuantityIsRefused(): void {
		$this->markTestSkipped( 'T004: save_product_meta() stores -3 as typed; the field has min=0 only in the browser.' );

		$product = $this->factories->simple_product();
		$saved   = $this->submit( $product->get_id(), array( '_wcmmq_max_qty' => '-3' ) );
		$this->assertGreaterThanOrEqual( 0, (float) $saved->get_meta( '_wcmmq_max_qty' ) );
	}

	// Tests: the save itself does no nonce or capability check; it relies on WooCommerce's save_meta_boxes.
	// Breaks: a nonce check added inside the callback (would then need this test updated).
	// Why: pinned so the framework move keeps the same trust boundary.
	public function testTheSaveReliesOnWooCommerceForNonceAndCapability(): void {
		wp_set_current_user( 0 );
		$product = $this->factories->simple_product();

		$this->assertEquals( 4, $this->submit( $product->get_id(), array( '_wcmmq_min_qty' => '4' ) )->get_meta( '_wcmmq_min_qty' ) );
	}
}

<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Products;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the limit fields on the product screen.
 */
class ProductsTest extends TestCase {

	/**
	 * Register the component as the admin boot does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		require_once WC()->plugin_path() . '/includes/admin/wc-meta-box-functions.php';
		$this->boot_component( Products::class );
	}

	/**
	 * Render the General tab panel for a product.
	 *
	 * @param int $id Product ID.
	 * @return string
	 */
	private function render( int $id ): string {
		global $post, $thepostid, $product_object;
		$post           = get_post( $id );
		$thepostid      = $id;
		$product_object = wc_get_product( $id );
		ob_start();
		do_action( 'woocommerce_product_options_general_product_data' );

		return ob_get_clean();
	}

	/**
	 * Submit the product form as WooCommerce does after its own nonce and capability checks.
	 *
	 * @param int                  $id   Product ID.
	 * @param array<string, mixed> $post Form values.
	 * @return \WC_Product
	 */
	private function submit( int $id, array $post ): \WC_Product {
		$_POST = array_merge( array( 'woocommerce_meta_nonce' => wp_create_nonce( 'woocommerce_save_data' ) ), $post );
		do_action( 'woocommerce_process_product_meta', $id, get_post( $id ) );

		return wc_get_product( $id );
	}

	// Tests: each limit field takes any decimal from 0 up.
	// Breaks: a field without the "any" step, which takes whole numbers only.
	// Why: the browser refuses to save the whole product over a step of 0.5.
	public function testEveryLimitFieldTakesDecimals(): void {
		$html = $this->render( $this->factories->simple_product()->get_id() );

		foreach ( array( '_wcmmq_min_qty', '_wcmmq_max_qty', '_wcmmq_step' ) as $id ) {
			$this->assertMatchesRegularExpression( "/<input[^>]*id=\"{$id}\"[^>]*step=\"any\" min=\"0\"/", $html );
		}
	}

	// Tests: the panel shows both boxes and the three limit fields with their saved values.
	// Breaks: render_fields unhooked or a field id renamed.
	// Why: the field ids are the meta the cart reads.
	public function testThePanelShowsEveryFieldWithItsValue(): void {
		$product = $this->factories->simple_product();
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => 3 ) );

		$html = $this->render( $product->get_id() );

		foreach ( array( '_wcmmq_disable', '_wcmmq_enable', '_wcmmq_min_qty', '_wcmmq_max_qty', '_wcmmq_step' ) as $id ) {
			$this->assertStringContainsString( 'name="' . $id . '"', $html );
		}
		$this->assertMatchesRegularExpression( '/name="_wcmmq_min_qty"[^>]*value="3"|value="3"[^>]*name="_wcmmq_min_qty"/', $html );
	}

	// Tests: the override fields are hidden until Override Global is ticked.
	// Breaks: the hidden class removed.
	// Why: the fields only apply with the box ticked.
	public function testTheOverrideFieldsAreHiddenUntilTheBoxIsTicked(): void {
		$product = $this->factories->simple_product();
		$this->assertStringContainsString( 'class="wcmmq-override-settings hidden"', $this->render( $product->get_id() ) );

		update_post_meta( $product->get_id(), '_wcmmq_enable', 'yes' );
		$this->assertStringContainsString( 'class="wcmmq-override-settings"', $this->render( $product->get_id() ) );
	}

	// Tests: the four extension actions fire, in order, once each.
	// Breaks: an action removed, renamed or moved.
	// Why: the Pro add-on puts its fields in the panel through them.
	public function testTheFourExtensionActionsFireInOrder(): void {
		$product = $this->factories->simple_product();
		$fired   = array();
		foreach ( array( 'before_override_settings', 'override_settings_top', 'override_settings_bottom', 'after_override_settings' ) as $name ) {
			add_action( 'wc_min_max_quantities_' . $name, function () use ( &$fired, $name ) { $fired[] = $name; } );
		}

		$this->render( $product->get_id() );

		$this->assertSame( array( 'before_override_settings', 'override_settings_top', 'override_settings_bottom', 'after_override_settings' ), $fired );
	}

	// Tests: the limits and both boxes are saved, and the cart then uses them.
	// Breaks: save_fields unhooked or a meta key renamed.
	// Why: the product screen is where owners set per-product limits.
	public function testTheProductLimitsAreSavedAndApplied(): void {
		$product = $this->factories->simple_product();

		$saved = $this->submit( $product->get_id(), array( '_wcmmq_min_qty' => '2', '_wcmmq_max_qty' => '8', '_wcmmq_step' => '2', '_wcmmq_enable' => 'yes' ) );

		$this->assertEquals( array( 2, 8, 2 ), array( $saved->get_meta( '_wcmmq_min_qty' ), $saved->get_meta( '_wcmmq_max_qty' ), $saved->get_meta( '_wcmmq_step' ) ) );
		$this->assertSame( array( 'yes', 'no' ), array( $saved->get_meta( '_wcmmq_enable' ), $saved->get_meta( '_wcmmq_disable' ) ) );
		wp_cache_flush();
		$this->assertSame( 'product', $this->plugin->limits->get_product_limits( $product->get_id() )['rule'] );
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
		$product = $this->factories->simple_product();
		$saved   = $this->submit( $product->get_id(), array( '_wcmmq_max_qty' => '-3' ) );
		$this->assertGreaterThanOrEqual( 0, (float) $saved->get_meta( '_wcmmq_max_qty' ) );
	}

	// Tests: a save without WooCommerce's nonce changes nothing.
	// Breaks: the nonce check removed.
	// Why: another page must not be able to change a product's limits.
	public function testASaveWithoutTheNonceChangesNothing(): void {
		$product = $this->factories->simple_product();

		$saved = $this->submit( $product->get_id(), array( 'woocommerce_meta_nonce' => '', '_wcmmq_min_qty' => '4' ) );

		$this->assertSame( '', $saved->get_meta( '_wcmmq_min_qty' ) );
	}
}

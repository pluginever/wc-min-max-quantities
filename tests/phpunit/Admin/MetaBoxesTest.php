<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\MetaBoxes;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the product screen panel.
 */
class MetaBoxesTest extends TestCase {

	/**
	 * Register the component as the admin boot does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		require_once WC()->plugin_path() . '/includes/admin/wc-meta-box-functions.php';
		$this->boot_component( MetaBoxes::class );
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
		// Pinned: the panel still calls wc_enqueue_js(), deprecated since WooCommerce 10.4.
		$this->setExpectedDeprecated( 'wc_enqueue_js' );
		ob_start();
		do_action( 'woocommerce_product_options_general_product_data' );

		return ob_get_clean();
	}

	// Tests: the panel shows both boxes and the three limit fields with their saved values.
	// Breaks: write_tab_options unhooked or a field id renamed.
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
	// Breaks: the display toggle removed.
	// Why: the fields only apply with the box ticked.
	public function testTheOverrideFieldsAreHiddenUntilTheBoxIsTicked(): void {
		$product = $this->factories->simple_product();
		$this->assertStringContainsString( 'wcmmq-override-settings" style="display:none;"', $this->render( $product->get_id() ) );

		update_post_meta( $product->get_id(), '_wcmmq_enable', 'yes' );
		$this->assertStringContainsString( 'wcmmq-override-settings" style=""', $this->render( $product->get_id() ) );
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
}

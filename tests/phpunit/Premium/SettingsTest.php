<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

use WP_REST_Request;
use WP_REST_Response;

/**
 * Tests for Pro's settings, read and saved through free's settings endpoint.
 *
 * @since   1.4.0
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class SettingsTest extends TestCase {

	/**
	 * Sign in as an administrator, with the settings read afresh.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->reset_settings();
	}

	/**
	 * Drop the settings cached by a test.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		parent::tearDown();
		$this->reset_settings();
	}

	/**
	 * Send a request to the settings route, which is not an admin request.
	 *
	 * @param string $method HTTP method.
	 * @param array  $body   JSON body.
	 * @return WP_REST_Response
	 */
	protected function request( string $method, array $body = array() ): WP_REST_Response {
		$request = new WP_REST_Request( $method, '/wcmmq/v1/settings' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );

		return rest_get_server()->dispatch( $request );
	}

	/**
	 * Every Pro field: group, name and default.
	 *
	 * @return array
	 */
	public function fields(): array {
		return array(
			array( 'general', 'min_total', 0 ),
			array( 'general', 'max_total', 0 ),
			array( 'general', 'min_total_after_discount', 0 ),
			array( 'general', 'ignore_category_limits', 'no' ),
			array( 'messages', 'enable_product_message', 'no' ),
			array( 'messages', 'rules_conditions_message', 'Please note the following rules and conditions:' ),
			array( 'messages', 'product_message_position', 'after' ),
			array( 'messages', 'min_qty_label', 'Minimum quantity' ),
			array( 'messages', 'max_qty_label', 'Maximum quantity' ),
			array( 'messages', 'min_qty_notice', 'The minimum allowed quantity for {product_name} is {min_qty}.' ),
			array( 'messages', 'max_qty_notice', 'The maximum allowed quantity for {product_name} is {max_qty}.' ),
			array( 'messages', 'step_notice', 'The quantity of {product_name} must be purchased in groups of {step}.' ),
			array( 'messages', 'min_total_notice', 'The minimum allowed total price for {product_name} is {min_total}.' ),
			array( 'messages', 'max_total_notice', 'The maximum allowed total price for {product_name} is {max_total}.' ),
			array( 'messages', 'min_cart_qty_notice', 'The minimum required quantity in the cart is {min_cart_qty}. Please consider increasing the quantity in your cart.' ),
			array( 'messages', 'max_cart_qty_notice', 'The maximum allowed order quantity is {max_cart_qty}. Please reduce the quantity in your cart.' ),
			array( 'messages', 'min_cart_total_notice', 'The minimum allowed order total value is {min_cart_total}. Please consider increasing the quantity in your cart.' ),
			array( 'messages', 'max_cart_total_notice', 'The maximum allowed order total value is {max_cart_total}. Please reduce the quantity in your cart.' ),
			array( 'messages', 'min_cat_qty_notice', 'You must have at least {min_cat_qty} items from the {category_name} category.' ),
			array( 'messages', 'max_cat_qty_notice', 'You can have a maximum of {max_cat_qty} items from the {category_name} category.' ),
			array( 'messages', 'min_cat_total_notice', 'You must purchase at least {min_cat_total} worth of products from the {category_name} category.' ),
			array( 'messages', 'max_cat_total_notice', 'You can purchase a maximum of {max_cat_total} worth of products from the {category_name} category.' ),
			array( 'messages', 'min_products_qty_notice', 'You must purchase at least {min_products_qty} different products from the {category_name} category.' ),
			array( 'messages', 'max_products_qty_notice', 'You can purchase a maximum of {max_products_qty} different products from the {category_name} category.' ),
		);
	}

	// Tests: each Pro field reaches the settings endpoint in its group, with its default when nothing is saved.
	// Breaks: Settings gated on is_admin(), or a field renamed, moved or given another default.
	// Why: the admin reads its settings over REST; a missing field is a setting the store owner can no longer change.
	/**
	 * @dataProvider fields
	 */
	public function testFieldReachesTheEndpoint( string $group, string $name, $default ): void {
		delete_option( 'wcmmq_' . $name );
		$data = $this->request( 'GET' )->get_data();

		$this->assertSame( $group, $data['fields']->{$name}['group'] );
		$this->assertSame( $default, $data['values']->{$name} );
	}

	// Tests: the product totals sit between the maximum quantity and the step.
	// Breaks: the position add_settings splits the general fields at.
	// Why: the totals would show apart from the product limits they belong to.
	public function testProductTotalsSitBeforeTheStep(): void {
		$names = array_keys( (array) $this->request( 'GET' )->get_data()['fields'] );

		$this->assertSame( array( 'min_qty', 'max_qty', 'min_total', 'max_total', 'step' ), array_slice( $names, (int) array_search( 'min_qty', $names, true ), 5 ) );
	}

	// Tests: saved values land in the options Pro has always read, cleaned.
	// Breaks: a field renamed, or its sanitize rule dropped.
	// Why: limits and wording would save without effect, or a script would reach the shopper.
	public function testSavedValuesLandInTheOptionsProReads(): void {
		$response = $this->request(
			'POST',
			array(
				'min_total'                => '49.99',
				'ignore_category_limits'   => 'yes',
				'product_message_position' => 'anywhere',
				'min_qty_notice'           => '<strong>{product_name}</strong> comes in {min_qty}s.<script>x</script>',
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 49.99, get_option( 'wcmmq_min_total' ) );
		$this->assertSame( 'yes', get_option( 'wcmmq_ignore_category_limits' ) );
		$this->assertSame( 'after', get_option( 'wcmmq_product_message_position' ) );
		$this->assertSame( '<strong>{product_name}</strong> comes in {min_qty}s.', get_option( 'wcmmq_min_qty_notice' ) );
	}

	// Tests: a maximum product total below the minimum is refused on its own field.
	// Breaks: 'total' left out of the limits free's get_limit_errors compares.
	// Why: no quantity could meet both totals, so no shopper could buy the product.
	public function testMaximumTotalBelowTheMinimumIsRefused(): void {
		$response = $this->request( 'POST', array( 'min_total' => '50', 'max_total' => '10' ) );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( array( 'max_total' ), array_keys( $response->get_data()['data']['params'] ) );
		$this->assertEquals( 0, get_option( 'wcmmq_min_total' ) );
	}

	// Tests: the multi vendor switch is left out when no vendor plugin is active.
	// Breaks: the class_exists check in get_general_fields.
	// Why: the switch would show on stores where it does nothing.
	public function testMultivendorFieldHiddenWithoutVendorPlugin(): void {
		$this->assertFalse( class_exists( 'WCFMmp' ) || class_exists( 'MVX' ) );
		$this->assertObjectNotHasProperty( 'enable_multivendor', $this->request( 'GET' )->get_data()['fields'] );
	}

	// Tests: the multi vendor switch shows when WCFM Marketplace is active.
	// Breaks: the class_exists check in get_general_fields.
	// Why: stores with a vendor plugin could not turn vendor limits on.
	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testMultivendorFieldShownWithVendorPlugin(): void {
		eval( 'class WCFMmp {}' );
		$this->assertSame( 'switch', $this->request( 'GET' )->get_data()['fields']->enable_multivendor['type'] );
	}
}

<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

/**
 * Tests for the blocks component.
 */
class BlocksTest extends TestCase {

	/**
	 * The cart as the Store API answers it to the blocks.
	 *
	 * @return array<string, mixed>
	 */
	private function store_api_cart(): array {
		return rest_do_request( new \WP_REST_Request( 'GET', '/wc/store/v1/cart' ) )->get_data();
	}

	// Tests: a cart that breaks a limit carries one error and a payment requirement, and neither once it meets the limit.
	// Breaks: the payment requirement not registered, or kept from an earlier check.
	// Why: the blocks show the error, and hide the express payment buttons by the requirement.
	public function testABrokenLimitIsAnErrorAndStopsEveryPaymentMethod(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_total' => 30 ) );
		$key  = $this->cart()->add_to_cart( $product->get_id(), 1 );
		$cart = $this->store_api_cart();

		$this->assertCount( 1, $cart['errors'] );
		$this->assertContains( 'wcmmq_limits_met', $cart['payment_requirements'] );

		$this->cart()->set_quantity( $key, 3 );
		$cart = $this->store_api_cart();

		$this->assertCount( 0, $cart['errors'] );
		$this->assertSame( array( 'products' ), $cart['payment_requirements'] );
	}

	// Tests: an error of another plugin leaves the payment methods alone.
	// Breaks: the source check on the notice.
	// Why: the express buttons would go for errors that are not ours.
	public function testAnotherPluginsErrorDoesNotStopThePaymentMethods(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0 ) );
		$this->cart()->add_to_cart( $product->get_id(), 1 );
		add_action( 'woocommerce_check_cart_items', static fn() => wc_add_notice( 'Theirs.', 'error' ) );

		$this->assertSame( array( 'products' ), $this->store_api_cart()['payment_requirements'] );
	}

	// Tests: an order sent to the Store API with a complete address is refused while a limit is broken, and accepted once it is met.
	// Breaks: our notices no longer reaching the Store API's cart check.
	// Why: the block checkout keeps its Place Order button, so only the server stands between the shopper and the order.
	public function testTheStoreApiRefusesAnOrderThatBreaksALimit(): void {
		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		update_option( 'woocommerce_cheque_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_total' => 30 ) );
		$product = $this->factories->simple_product( array( 'virtual' => true ) );
		$key     = $this->cart()->add_to_cart( $product->get_id(), 1 );

		$refused = $this->place_order();
		$this->assertSame( 409, $refused->get_status() );
		$this->assertCount( 0, wc_get_orders( array( 'status' => array( 'pending', 'on-hold', 'processing' ) ) ) );

		$this->cart()->set_quantity( $key, 3 );
		$placed = $this->place_order();
		$this->assertSame( 200, $placed->get_status(), wp_json_encode( $placed->get_data() ) );
	}

	/**
	 * Send the order as the block checkout does.
	 *
	 * @return \WP_REST_Response
	 */
	private function place_order(): \WP_REST_Response {
		$address = array( 'first_name' => 'Ada', 'last_name' => 'Moss', 'address_1' => '1 Main St', 'city' => 'Austin', 'state' => 'TX', 'postcode' => '73301', 'country' => 'US', 'email' => 'ada@example.com', 'phone' => '5125550100' );
		$request = new \WP_REST_Request( 'POST', '/wc/store/v1/checkout' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( array( 'billing_address' => $address, 'shipping_address' => $address, 'payment_method' => 'cheque' ) ) );

		return rest_do_request( $request );
	}
}

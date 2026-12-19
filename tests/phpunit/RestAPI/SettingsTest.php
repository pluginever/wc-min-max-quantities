<?php

namespace PluginEver\MinMaxQuantities\Tests\RestAPI;

use PluginEver\MinMaxQuantities\Tests\TestCase;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Tests the settings REST endpoint.
 *
 * @since 2.5.0
 */
class SettingsTest extends TestCase {

	/**
	 * Start a REST server with the plugin routes.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Send a request to the settings route.
	 *
	 * @since 2.5.0
	 * @param string               $method HTTP method.
	 * @param array<string, mixed> $body   JSON body.
	 * @return WP_REST_Response
	 */
	private function request( string $method, array $body = array() ): WP_REST_Response {
		$request = new WP_REST_Request( $method, '/wcmmq/v1/settings' );

		if ( $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}

		return rest_get_server()->dispatch( $request );
	}

	public function test_the_settings_are_read_with_the_stored_values_and_defaults(): void {
		$this->as_admin();
		update_option( 'wcmmq_min_qty', '3' );

		$data = $this->request( 'GET' )->get_data();

		$this->assertSame( 'General', $data['groups']->general['title'] );
		$this->assertSame(
			array( 'product_limits', 'min_qty', 'max_qty', 'step', 'cart_limits', 'min_cart_qty', 'max_cart_qty', 'min_cart_total', 'max_cart_total' ),
			array_keys( (array) $data['fields'] )
		);
		$this->assertArrayNotHasKey( 'sanitize', $data['fields']->min_qty );
		$this->assertSame( '3', $data['values']->min_qty );
		$this->assertSame( 0, $data['values']->max_cart_total );
		$this->assertObjectNotHasProperty( 'product_limits', $data['values'] );
	}

	public function test_a_shop_manager_may_read_and_a_customer_may_not(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->assertSame( 200, $this->request( 'GET' )->get_status() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		$this->assertSame( 403, $this->request( 'GET' )->get_status() );
		$this->assertSame( 403, $this->request( 'POST', array( 'min_qty' => 2 ) )->get_status() );
		$this->assertFalse( get_option( 'wcmmq_min_qty' ) );
	}

	public function test_saved_values_land_in_the_options_the_cart_reads(): void {
		$this->as_admin();

		$response = $this->request(
			'POST',
			array(
				'min_qty'        => '6',
				'step'           => '2',
				'min_cart_total' => '10.5',
				'max_cart_total' => '',
				'product_limits' => 'x',
				'unknown'        => 'x',
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 6, get_option( 'wcmmq_min_qty' ) );
		$this->assertSame( 2, get_option( 'wcmmq_step' ) );
		$this->assertSame( 10.5, get_option( 'wcmmq_min_cart_total' ) );
		$this->assertSame( 0.0, get_option( 'wcmmq_max_cart_total' ) );
		$this->assertFalse( get_option( 'wcmmq_product_limits' ) );
		$this->assertFalse( get_option( 'wcmmq_unknown' ) );
		$this->assertSame( 6, $response->get_data()['values']->min_qty );
		$this->assertSame( 6, $this->plugin->limits->get_product_limits( $this->factories->simple_product()->get_id() )['min_qty'] );
	}

	public function test_a_negative_or_non_numeric_value_is_refused_and_nothing_is_saved(): void {
		$this->as_admin();

		$response = $this->request(
			'POST',
			array(
				'min_qty'        => '4',
				'max_qty'        => '-1',
				'min_cart_total' => 'abc',
			)
		);

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( array( 'max_qty', 'min_cart_total' ), array_keys( $response->get_data()['data']['params'] ) );
		$this->assertFalse( get_option( 'wcmmq_min_qty' ) );
	}

	// Tests: a maximum below its minimum and a quantity off the step are refused, each on its own field.
	// Breaks: get_limit_errors not called, or comparing only the values sent.
	// Why: such limits cannot be met, so no shopper could check out.
	public function test_limits_that_contradict_each_other_are_refused(): void {
		$this->as_admin();
		update_option( 'wcmmq_min_cart_total', 50 );

		$response = $this->request(
			'POST',
			array(
				'min_qty'        => '7',
				'max_qty'        => '12',
				'step'           => '6',
				'max_cart_total' => '10',
			)
		);

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( array( 'max_cart_total', 'min_qty' ), array_keys( $response->get_data()['data']['params'] ) );
		$this->assertFalse( get_option( 'wcmmq_min_qty' ) );
	}

	// Tests: limits stored before the check, sent back unchanged, do not block another setting.
	// Breaks: the check run on every value instead of the changed ones.
	// Why: an updated store must still be able to save.
	public function test_stored_limits_that_contradict_do_not_block_another_setting(): void {
		$this->as_admin();
		update_option( 'wcmmq_min_qty', 5 );
		update_option( 'wcmmq_step', 2 );

		$response = $this->request(
			'POST',
			array(
				'min_qty'      => 5,
				'step'         => 2,
				'max_cart_qty' => '9',
			)
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 9, get_option( 'wcmmq_max_cart_qty' ) );
	}
}

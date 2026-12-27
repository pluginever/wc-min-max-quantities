<?php

namespace PluginEver\MinMaxQuantities\Tests\RestAPI\Controllers;

use PluginEver\MinMaxQuantities\Tests\TestCase;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Tests the settings REST endpoint.
 *
 * @since 3.0.0
 */
class SettingsTest extends TestCase {

	/**
	 * Start a REST server with the plugin routes.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
	}

	/**
	 * Drop the settings cached with a test's filters.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function tearDown(): void {
		parent::tearDown();
		$this->reset_settings();
	}

	/**
	 * Send a request to the settings route.
	 *
	 * @since 3.0.0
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

		$this->assertSame( array( 'general', 'advanced' ), array_keys( (array) $data['groups'] ) );
		$this->assertSame(
			array( 'product_limits', 'min_qty', 'max_qty', 'step', 'cart_limits', 'min_cart_qty', 'max_cart_qty', 'min_cart_total', 'max_cart_total', 'data', 'delete_data' ),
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

	// Tests: the settings screen saves 2.5 with a step of 0.5 in a store that sells decimals; one that does not saves 2 and its fields take whole numbers only.
	// Breaks: the absint rule, the field's step, or the check that the step divides the minimum.
	// Why: the owner types 2.5 and gets 2 without a word.
	public function testQuantitiesFollowTheStoresQuantitySetting(): void {
		$this->as_admin();
		$response = $this->request( 'POST', array( 'min_qty' => '2.5' ) );
		$this->assertSame( '2', (string) get_option( 'wcmmq_min_qty' ) );
		$this->assertSame( 1, $response->get_data()['fields']->min_qty['step'] );

		$this->sell_decimal_quantities();
		$this->reset_settings();
		$response = $this->request( 'POST', array( 'min_qty' => '2.4', 'step' => '0.1' ) );
		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '2.4', (string) get_option( 'wcmmq_min_qty' ) );
		$this->assertSame( '0.1', (string) get_option( 'wcmmq_step' ) );
		$this->assertSame( 'any', $response->get_data()['fields']->min_qty['step'] );
	}

	// Tests: a step of 3 is saved in a store whose minimum is 1.
	// Breaks: asking a minimum below the step to be a multiple of it.
	// Why: selling from 1 in steps of 3 starts at 3, which worked before; the owner would be stopped for nothing.
	public function testAMinimumBelowTheStepIsSaved(): void {
		$this->as_admin();
		update_option( 'wcmmq_min_qty', 1 );
		$this->assertSame( 200, $this->request( 'POST', array( 'step' => '3' ) )->get_status() );
		$this->assertSame( '3', (string) get_option( 'wcmmq_step' ) );
	}

	// Tests: a maximum below its minimum and a quantity off the step are refused, each on its own field.
	// Breaks: get_limit_errors not called, or comparing only the values sent.
	// Why: such limits cannot be met, so no shopper could check out.
	public function testLimitsThatContradictEachOtherAreRefused(): void {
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
	public function testStoredLimitsThatContradictDoNotBlockAnotherSetting(): void {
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

	// Tests: a field marked show_in_rest false is neither returned nor saved.
	// Breaks: the show_in_rest check dropped from get_settings().
	// Why: an extension keeps a secret field out of the browser this way.
	public function testAFieldHiddenFromRestIsNeitherReturnedNorSaved(): void {
		$this->as_admin();
		add_filter(
			'wc_min_max_quantities_settings',
			static function ( $settings ) {
				$settings['general']['fields']['min_qty']['show_in_rest'] = false;

				return $settings;
			}
		);
		$this->reset_settings();

		$response = $this->request( 'POST', array( 'min_qty' => '6' ) );

		$this->assertObjectNotHasProperty( 'min_qty', $response->get_data()['fields'] );
		$this->assertFalse( get_option( 'wcmmq_min_qty' ) );
	}

	// Tests: a shop manager neither sees nor saves the switch that deletes the data; an administrator does both.
	// Breaks: the capability dropped from the field or not checked on save.
	// Why: wiping the store's limits stays with administrators.
	public function testOnlyAnAdministratorReachesTheDeleteDataSwitch(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$response = $this->request( 'POST', array( 'delete_data' => 'yes' ) );

		$this->assertObjectNotHasProperty( 'delete_data', $response->get_data()['fields'] );
		$this->assertObjectNotHasProperty( 'advanced', $response->get_data()['groups'] );
		$this->assertFalse( get_option( 'wcmmq_delete_data' ) );

		$this->as_admin();
		$this->request( 'POST', array( 'delete_data' => 'yes' ) );
		$this->assertSame( 'yes', get_option( 'wcmmq_delete_data' ) );
	}
}

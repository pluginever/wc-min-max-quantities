<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Rules;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Tests for the rules REST routes.
 *
 * @since   1.4.0
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Rules
 */
class ControllerTest extends TestCase {

	/**
	 * Start a REST server with the plugin routes and sign in a shop manager.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
		$this->factories->sign_in( 'shop_manager' );
	}

	/**
	 * Send a request.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route under /wcmmq/v1.
	 * @param array  $body   JSON body.
	 * @return WP_REST_Response
	 */
	protected function request( string $method, string $route, array $body = array() ): WP_REST_Response {
		$request = new WP_REST_Request( $method, '/wcmmq/v1/' . $route );
		if ( $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}

		return rest_get_server()->dispatch( $request );
	}

	/**
	 * A rule as the editor sends it.
	 *
	 * @param array $data Fields over the defaults.
	 * @return array
	 */
	protected function body( array $data = array() ): array {
		return $data + array(
			'name'       => 'Wholesale',
			'status'     => 'active',
			'priority'   => 10,
			'conditions' => array( 'match' => 'all', 'rules' => array( array( 'id' => 'a', 'field' => 'user_role', 'operator' => 'includes', 'value' => array( 'customer' ) ) ) ),
			'actions'    => array( 'match' => 'all', 'rules' => array( array( 'id' => 'b', 'field' => 'min_quantity', 'operator' => 'set_to', 'value' => '6' ) ) ),
		);
	}

	// Tests: a shop manager creates, reads, lists, updates and deletes a rule, and the editor's action rows are stored as actions.
	// Breaks: a CRUD route, or the mapping between the editor's rows and the stored actions.
	// Why: the Rules screen could not keep a rule.
	public function testAShopManagerKeepsARule(): void {
		$created = $this->request( 'POST', 'rules', $this->body() );
		$this->assertSame( 201, $created->get_status() );
		$id = $created->get_data()['id'];
		$this->assertSame( array( array( 'action' => 'min_quantity', 'value' => 6 ) ), $this->stored_rule( $id )['actions'] );

		$read = $this->request( 'GET', "rules/{$id}" )->get_data();
		$this->assertSame( 'min_quantity', $read['actions']['rules'][0]['field'] );
		$this->assertSame( array( 'set_to', 6 ), array( $read['actions']['rules'][0]['operator'], $read['actions']['rules'][0]['value'] ) );
		$this->assertSame( array( $id ), wp_list_pluck( $this->request( 'GET', 'rules' )->get_data(), 'id' ) );

		$this->request( 'PUT', "rules/{$id}", $this->body( array( 'name' => 'Trade', 'status' => 'inactive' ) ) );
		$this->assertSame( array( 'Trade', 'inactive' ), array( $this->stored_rule( $id )['name'], $this->stored_rule( $id )['status'] ) );

		$this->assertSame( 200, $this->request( 'DELETE', "rules/{$id}" )->get_status() );
		$this->assertNull( $this->stored_rule( $id ) );
	}

	// Tests: a rule created with no priority goes after the existing rules.
	// Breaks: the create defaulting the priority to 0.
	// Why: a new rule would beat every converted role rule for the shoppers it matches.
	public function testANewRuleGoesLast(): void {
		$this->factories->rule( array( 'priority' => 3 ) );
		$body = $this->body();
		unset( $body['priority'] );

		$this->assertSame( 4, $this->request( 'POST', 'rules', $body )->get_data()['priority'] );
	}

	// Tests: a customer is refused every rules route.
	// Breaks: the permission on the route group.
	// Why: any signed-in shopper could change the store's limits.
	public function testACustomerIsRefused(): void {
		$this->factories->sign_in( 'customer' );

		$this->assertSame( 403, $this->request( 'GET', 'rules' )->get_status() );
		$this->assertSame( 403, $this->request( 'POST', 'rules', $this->body() )->get_status() );
		$this->assertSame( 403, $this->request( 'GET', 'rules/options' )->get_status() );
	}

	// Tests: a negative limit or a maximum below the minimum is refused with a 400 naming the action.
	// Breaks: the controller skipping validate.
	// Why: a rule could make products impossible to buy.
	public function testAnInvalidRuleIsRefused(): void {
		$negative = $this->request( 'POST', 'rules', $this->body( array( 'actions' => array( 'match' => 'all', 'rules' => array( array( 'field' => 'min_quantity', 'operator' => 'set_to', 'value' => '-2' ) ) ) ) ) );
		$this->assertSame( 400, $negative->get_status() );
		$this->assertSame( 'min_quantity', $negative->get_data()['data']['field'] );

		$below = $this->request( 'POST', 'rules', $this->body( array( 'actions' => array( 'match' => 'all', 'rules' => array( array( 'field' => 'min_quantity', 'operator' => 'set_to', 'value' => '5' ), array( 'field' => 'max_quantity', 'operator' => 'set_to', 'value' => '2' ) ) ) ) ) );
		$this->assertSame( 400, $below->get_status() );
		$this->assertSame( array(), get_posts( array( 'post_type' => 'wcmmq_rule', 'post_status' => 'any' ) ) );
	}

	// Tests: reorder sets each rule's priority to its place in the list.
	// Breaks: the reorder route or the priority write.
	// Why: dragging rules into order would not change which one wins.
	public function testReorderSetsThePriorities(): void {
		$first  = $this->factories->rule( array( 'priority' => 1 ) );
		$second = $this->factories->rule( array( 'priority' => 2 ) );

		$this->request( 'POST', 'rules/actions/reorder', array( 'ids' => array( $second, $first ) ) );

		$this->assertSame( array( 1, 2 ), array( $this->stored_rule( $second )['priority'], $this->stored_rule( $first )['priority'] ) );
	}

	// Tests: duplicate returns an unsaved, inactive copy with "(copy)" after its name, and saves nothing.
	// Breaks: the duplicate route, or the copy marked active.
	// Why: a copy that is active at once would change the cart before the owner edits it.
	public function testDuplicateCopiesARuleSwitchedOff(): void {
		$id   = $this->factories->rule( array( 'name' => 'Wholesale', 'actions' => array( array( 'action' => 'min_quantity', 'value' => 6 ) ) ) );
		$copy = $this->request( 'GET', "rules/{$id}/duplicate" )->get_data();

		$this->assertSame( array( null, 'Wholesale (copy)', 'inactive', 'min_quantity', 6 ), array( $copy['id'], $copy['name'], $copy['status'], $copy['actions']['rules'][0]['field'], $copy['actions']['rules'][0]['value'] ) );
		$this->assertCount( 1, get_posts( array( 'post_type' => 'wcmmq_rule', 'post_status' => 'any', 'fields' => 'ids' ) ) );
	}

	// Tests: config lists the subjects, the conditions and the actions with the control each draws.
	// Breaks: a condition or action missing from the filters, or the field shape the builder reads.
	// Why: the rule editor would offer nothing to pick.
	public function testConfigListsWhatARuleCanUse(): void {
		$config = $this->request( 'GET', 'rules/options' )->get_data();

		$this->assertSame( array( 'limit', 'order' ), array_keys( $config['subjects'] ) );
		$this->assertSame( array( 'product', 'category', 'user_role', 'country', 'cart_subtotal', 'weekday' ), array_keys( $config['conditions'] ) );
		$this->assertContains( 'override_product_limits', array_keys( $config['actions'] ) );
		$this->assertSame( array( 'value' => 'set_to', 'label' => 'set to', 'arity' => 1 ), $config['actions']['min_quantity']['operators'][0] );
	}

	// Tests: test reports, for an unsaved rule, whether it matches a product for a role, each condition's outcome, and the limits it would set.
	// Breaks: the test route, or the role not reaching the role condition.
	// Why: an owner could not check a rule before saving it (R07).
	public function testTestExplainsAnUnsavedRule(): void {
		$product = $this->factories->simple_product();

		$data = $this->request( 'POST', 'rules/test', array( 'rule' => $this->body(), 'product_id' => $product->get_id(), 'role' => 'customer' ) )->get_data();

		$this->assertTrue( $data['matched'] );
		$this->assertTrue( $data['conditions'][0]['passed'] );
		$this->assertSame( 6, $data['limits']['min_qty'] );

		$data = $this->request( 'POST', 'rules/test', array( 'rule' => $this->body(), 'product_id' => $product->get_id(), 'role' => 'guest' ) )->get_data();
		$this->assertFalse( $data['matched'] );
	}
}

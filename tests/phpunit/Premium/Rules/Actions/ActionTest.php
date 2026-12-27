<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Rules\Actions;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for the actions a rule can take.
 *
 * @since   1.4.0
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Rules\Actions
 */
class ActionTest extends TestCase {

	/**
	 * Apply one action to an empty value.
	 *
	 * @param string $name  Action name.
	 * @param mixed  $value Row value.
	 * @return array
	 */
	protected function apply( string $name, $value ): array {
		return wc_min_max_quantities()->rules->get_action( $name )->apply( array(), array( 'action' => $name, 'value' => $value ), array() );
	}

	// Tests: each limit action writes its value to the plugin's own key, quantities as whole numbers and amounts as decimals.
	// Breaks: an action writing another key or casting an amount to a whole number.
	// Why: the cart checks read these keys; a rule's limit would be lost or rounded.
	public function testEachLimitActionWritesItsKey(): void {
		$this->assertSame( array( 'min_qty' => 6 ), $this->apply( 'min_quantity', '6' ) );
		$this->assertSame( array( 'max_qty' => 12 ), $this->apply( 'max_quantity', '12' ) );
		$this->assertSame( array( 'step' => 3 ), $this->apply( 'step', '3' ) );
		$this->assertSame( array( 'min_total' => 49.5 ), $this->apply( 'min_total', '49.5' ) );
		$this->assertSame( array( 'max_total' => 900.0 ), $this->apply( 'max_total', '900' ) );
	}

	// Tests: each order action writes its value to the order limit key, as whole numbers as the order limits are today.
	// Breaks: an order action writing another key.
	// Why: role order limits converted to rules would not reach the order check.
	public function testEachOrderActionWritesItsKey(): void {
		$this->assertSame( array( 'min_qty' => 2 ), $this->apply( 'min_order_quantity', '2' ) );
		$this->assertSame( array( 'max_qty' => 9 ), $this->apply( 'max_order_quantity', '9' ) );
		$this->assertSame( array( 'min_total' => 99.99 ), $this->apply( 'min_order_total', '99.99' ) );
		$this->assertSame( array( 'max_total' => 800.0 ), $this->apply( 'max_order_total', '800' ) );
	}

	// Tests: a quantity action keeps 2.5 in a store that sells decimals and reads it as 2 in one that does not.
	// Breaks: casting the value to a whole number.
	// Why: a rule for 2.5 metres would ask for 2.
	public function testAQuantityActionFollowsTheStoresQuantitySetting(): void {
		$this->assertSame( array( 'min_qty' => 2 ), $this->apply( 'min_quantity', '2.5' ) );

		remove_filter( 'woocommerce_stock_amount', 'intval' );
		add_filter( 'woocommerce_stock_amount', 'floatval' );
		$this->assertSame( array( 'min_qty' => 2.5 ), $this->apply( 'min_quantity', '2.5' ) );
	}

	// Tests: each switch action turns its flag on.
	// Breaks: a switch action writing another key.
	// Why: count together, combine, ignore category and override would do nothing.
	public function testEachSwitchActionTurnsItsFlagOn(): void {
		$this->assertSame( array( 'together' => true ), $this->apply( 'count_together', '' ) );
		$this->assertSame( array( 'combine' => true ), $this->apply( 'combine_variations', '' ) );
		$this->assertSame( array( 'ignore_category' => true ), $this->apply( 'ignore_category_limits', '' ) );
		$this->assertSame( array( 'override' => true ), $this->apply( 'override_product_limits', '' ) );
	}
}

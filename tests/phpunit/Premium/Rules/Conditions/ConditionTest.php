<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Rules\Conditions;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for the conditions a rule can ask.
 *
 * @since   1.4.0
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Rules\Conditions
 */
class ConditionTest extends TestCase {

	/**
	 * Whether one row matches the context.
	 *
	 * @param string $field    Condition name.
	 * @param string $operator Operator.
	 * @param mixed  $value    Value on the row.
	 * @param array  $context  Context.
	 * @param array  $extra    Other row fields.
	 * @return bool
	 */
	protected function row_matches( string $field, string $operator, $value, array $context = array(), array $extra = array() ): bool {
		$rules = wc_min_max_quantities()->rules;

		return $rules->matches( array( 'match' => 'all', 'rules' => array( array( 'field' => $field, 'operator' => $operator, 'value' => $value ) + $extra ) ), $context );
	}

	// Tests: the product condition matches the product, its variations, and a cart holding it under each item scope.
	// Breaks: Product::get_value dropping the parent id, or the scope count.
	// Why: a rule for one product would miss its variations or the cart checks.
	public function testProduct(): void {
		$variable  = $this->factories->variable_product( 1 );
		$variation = wc_get_product( $variable->get_children()[0] );
		$other     = $this->factories->simple_product();
		$ids       = array( (string) $variable->get_id() );

		$this->assertTrue( $this->row_matches( 'product', 'includes', $ids, array( 'product' => $variation ) ) );
		$this->assertFalse( $this->row_matches( 'product', 'includes', $ids, array( 'product' => $other ) ) );
		$this->assertTrue( $this->row_matches( 'product', 'excludes', $ids, array( 'product' => $other ) ) );

		$this->add_to_cart( $other->get_id(), 1 );
		$this->assertFalse( $this->row_matches( 'product', 'includes', $ids, array(), array( 'scope' => 'any' ) ) );
		$this->add_to_cart( $variable->get_id(), 1, $variation->get_id() );
		$this->assertTrue( $this->row_matches( 'product', 'includes', $ids, array(), array( 'scope' => 'any' ) ) );
		$this->assertFalse( $this->row_matches( 'product', 'includes', $ids, array(), array( 'scope' => 'all' ) ) );
		$this->assertTrue( $this->row_matches( 'product', 'includes', $ids, array(), array( 'scope' => 'not_all' ) ) );
	}

	// Tests: the category condition matches a product's own categories and not their parents.
	// Breaks: Category::get_value adding ancestors.
	// Why: converted category role limits cover the product's own categories only; a parent match would widen them.
	public function testCategoryMatchesOwnCategoriesOnly(): void {
		$parent  = $this->factories->category();
		$child   = wp_insert_term( 'Child ' . wp_generate_password( 4, false ), 'product_cat', array( 'parent' => $parent ) )['term_id'];
		$product = $this->factories->simple_product( array( 'category_ids' => array( $child ) ) );

		$this->assertTrue( $this->row_matches( 'category', 'includes', array( (string) $child ), array( 'product' => $product ) ) );
		$this->assertFalse( $this->row_matches( 'category', 'includes', array( (string) $parent ), array( 'product' => $product ) ) );
	}

	// Tests: the role condition reads the customer's roles, and a guest as guest.
	// Breaks: UserRole::get_value reading another user, or no guest value.
	// Why: role rules (L11) would hold the wrong shoppers.
	public function testUserRole(): void {
		$this->assertTrue( $this->row_matches( 'user_role', 'includes', array( 'guest' ) ) );

		$this->factories->sign_in( 'customer' );
		$this->assertTrue( $this->row_matches( 'user_role', 'includes', array( 'customer' ) ) );
		$this->assertFalse( $this->row_matches( 'user_role', 'includes', array( 'guest', 'shop_manager' ) ) );
	}

	// Tests: the country condition reads the shipping country, then the billing country.
	// Breaks: Country::get_value reading neither.
	// Why: country rules would hold the wrong shoppers.
	public function testCountry(): void {
		WC()->customer->set_billing_country( 'DE' );
		WC()->customer->set_shipping_country( '' );
		$this->assertTrue( $this->row_matches( 'country', 'includes', array( 'DE' ) ) );

		WC()->customer->set_shipping_country( 'FR' );
		$this->assertFalse( $this->row_matches( 'country', 'includes', array( 'DE' ) ) );
	}

	// Tests: the cart subtotal condition compares the subtotal as a number, between included.
	// Breaks: CartSubtotal reading another total, or the numeric compare.
	// Why: spend-based rules would switch at the wrong amount.
	public function testCartSubtotal(): void {
		$this->add_to_cart( $this->factories->simple_product( array( 'regular_price' => '10' ) )->get_id(), 3 );

		$this->assertTrue( $this->row_matches( 'cart_subtotal', 'gte', '30' ) );
		$this->assertFalse( $this->row_matches( 'cart_subtotal', 'gt', '30' ) );
		$this->assertTrue( $this->row_matches( 'cart_subtotal', 'between', array( '20', '30' ) ) );
	}

	// Tests: the weekday condition reads the day of the context's time, Monday as 1.
	// Breaks: Weekday reading another date format.
	// Why: day-of-week rules would switch on the wrong day.
	public function testWeekday(): void {
		$monday = strtotime( '2026-12-21 12:00:00 UTC' );

		$this->assertTrue( $this->row_matches( 'weekday', 'includes', array( '1' ), array( 'time' => $monday ) ) );
		$this->assertFalse( $this->row_matches( 'weekday', 'includes', array( '7' ), array( 'time' => $monday ) ) );
	}

	// Tests: a row whose operator the condition does not accept, or that has no value, never matches.
	// Breaks: Condition::matches skipping its operator or empty-value checks.
	// Why: a half-filled row in the editor would match every shopper.
	public function testAnIncompleteRowNeverMatches(): void {
		$this->assertFalse( $this->row_matches( 'user_role', 'gt', array( 'guest' ) ) );
		$this->assertFalse( $this->row_matches( 'user_role', 'includes', array() ) );
	}
}

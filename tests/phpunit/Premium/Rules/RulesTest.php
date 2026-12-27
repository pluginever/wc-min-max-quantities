<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Rules;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for the rules: storage, matching and the limits they set.
 *
 * @since   1.4.0
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Rules
 */
class RulesTest extends TestCase {

	/**
	 * A condition row.
	 *
	 * @param string $field    Condition name.
	 * @param string $operator Operator.
	 * @param mixed  $value    Value.
	 * @return array
	 */
	protected function row( string $field, string $operator, $value ): array {
		return array( 'id' => uniqid(), 'field' => $field, 'operator' => $operator, 'value' => $value );
	}

	/**
	 * Conditions that all have to match.
	 *
	 * @param array ...$rows Rows.
	 * @return array
	 */
	protected function all( array ...$rows ): array {
		return array( 'match' => 'all', 'rules' => $rows );
	}

	// -- Sanitize -------------------------------------------------------------

	// Tests: sanitize keeps a condition row whose condition is not registered, and drops an action that is not.
	// Breaks: sanitize dropping unknown condition rows, or keeping unknown actions.
	// Why: dropping the row would widen the rule to every shopper when the plugin that added a condition is switched off.
	public function testSanitizeKeepsUnknownConditionsAndDropsUnknownActions(): void {
		$rule = wc_min_max_quantities()->rules->sanitize(
			array(
				'conditions' => $this->all( $this->row( 'unknown', 'eq', 'x' ) ),
				'actions'    => array( array( 'action' => 'unknown', 'value' => 1 ), array( 'action' => 'min_quantity', 'value' => '2' ) ),
			)
		);

		$this->assertSame( 'unknown', $rule['conditions']['rules'][0]['field'] );
		$this->assertSame( array( array( 'action' => 'min_quantity', 'value' => 2 ) ), $rule['actions'] );
	}

	// Tests: sanitize drops a condition row with no field.
	// Breaks: sanitize keeping a row the owner never filled in.
	// Why: the blank row never matches, so the rule shows active and never fires.
	public function testSanitizeDropsABlankConditionRow(): void {
		$rule = wc_min_max_quantities()->rules->sanitize( array( 'conditions' => $this->all( $this->row( '', '', '' ) ) ) );

		$this->assertSame( array(), $rule['conditions']['rules'] );
	}

	// -- Matching -----------------------------------------------------------

	// Tests: of two matching rules, the one with the lower priority number sets the limits.
	// Breaks: rules loaded in another order, or every match applied.
	// Why: the store owner's priority would not decide which rule wins.
	public function testTheFirstMatchingRuleByPrioritySetsTheLimits(): void {
		$product = $this->factories->simple_product();
		$this->factories->rule( array( 'priority' => 20, 'actions' => array( array( 'action' => 'min_quantity', 'value' => 5 ) ) ) );
		$this->factories->rule( array( 'priority' => 10, 'actions' => array( array( 'action' => 'min_quantity', 'value' => 3 ) ) ) );

		$limits = $this->limits( $product->get_id() );
		$this->assertSame( array( 3, 'rule' ), array( $limits['min_qty'], $limits['rule'] ) );
	}

	// Tests: an inactive rule sets nothing.
	// Breaks: get_rules loading drafts.
	// Why: switching a rule off would not stop it.
	public function testAnInactiveRuleSetsNothing(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$product = $this->factories->simple_product();
		$this->factories->rule( array( 'enabled' => false, 'actions' => array( array( 'action' => 'min_quantity', 'value' => 5 ) ) ) );

		$this->assertSame( 2, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: a rule whose conditions do not match leaves the product to the next limit.
	// Breaks: matches() ignoring a failed row.
	// Why: a wholesale rule would hold every shopper.
	public function testARuleThatDoesNotMatchSetsNothing(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$product = $this->factories->simple_product();
		$this->factories->rule( array( 'conditions' => $this->all( $this->row( 'user_role', 'includes', array( 'wholesale' ) ) ), 'actions' => array( array( 'action' => 'min_quantity', 'value' => 5 ) ) ) );
		$this->factories->sign_in( 'customer' );

		$this->assertSame( 2, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: a row whose condition is not registered never matches.
	// Breaks: an unknown row counted as passed.
	// Why: a rule would widen to every shopper when the plugin that added a condition is switched off.
	public function testAnUnknownConditionNeverMatches(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$product = $this->factories->simple_product();
		$this->factories->rule( array( 'conditions' => $this->all( $this->row( 'unknown', 'eq', 'x' ) ), 'actions' => array( array( 'action' => 'min_quantity', 'value' => 5 ) ) ) );

		$this->assertSame( 2, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: a rule for a category limits the products in it and leaves the others.
	// Breaks: the category condition reading the wrong product or terms.
	// Why: category rules (R01) would hold the wrong products.
	public function testACategoryRuleLimitsItsProductsOnly(): void {
		update_option( 'wcmmq_min_qty', '1' );
		$category = $this->factories->category();
		$inside   = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$outside  = $this->factories->simple_product();
		$this->factories->rule( array( 'conditions' => $this->all( $this->row( 'category', 'includes', array( (string) $category ) ) ), 'actions' => array( array( 'action' => 'min_quantity', 'value' => 6 ) ) ) );

		$this->assertSame( 6, $this->limits( $inside->get_id() )['min_qty'] );
		$this->assertSame( 1, $this->limits( $outside->get_id() )['min_qty'] );
	}

	// Tests: "product includes only" a variable product matches its variations.
	// Breaks: the variation's own id counted against the list.
	// Why: an "includes only" rule on a variable product would never apply.
	public function testIncludesOnlyAVariableProductMatchesItsVariations(): void {
		$product   = $this->factories->variable_product();
		$variation = $product->get_children()[0];
		$this->factories->rule( array( 'conditions' => $this->all( $this->row( 'product', 'includes_only', array( (string) $product->get_id() ) ) ), 'actions' => array( array( 'action' => 'min_quantity', 'value' => 4 ) ) ) );

		$this->assertSame( 4, $this->limits( $product->get_id(), $variation )['min_qty'] );
	}

	// -- Precedence -----------------------------------------------------------

	// Tests: a product's own limits beat a matching rule, and the rule beats the category defaults and the global limits.
	// Breaks: the rule lookup moving above the product or below the category.
	// Why: a store owner's product settings would be overruled by a general rule.
	public function testARuleSitsBelowTheProductAndAboveTheCategory(): void {
		$category = $this->factories->category( array( 'product_limits' => 'yes', 'min_qty' => '4' ) );
		$own      = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$other    = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		update_post_meta( $own->get_id(), '_wcmmq_enable', 'yes' );
		update_post_meta( $own->get_id(), '_wcmmq_min_qty', '2' );
		$this->factories->rule( array( 'actions' => array( array( 'action' => 'min_quantity', 'value' => 5 ) ) ) );

		$this->assertSame( 2, $this->limits( $own->get_id() )['min_qty'] );
		$this->assertSame( 5, $this->limits( $other->get_id() )['min_qty'] );
	}

	// Tests: a rule with the override action beats a product's own limits.
	// Breaks: the override lookup missing or running after the product's limits.
	// Why: converted role limits beat product limits today; they would stop doing so.
	public function testAnOverrideRuleBeatsTheProductsOwnLimits(): void {
		$product = $this->factories->simple_product();
		update_post_meta( $product->get_id(), '_wcmmq_enable', 'yes' );
		update_post_meta( $product->get_id(), '_wcmmq_min_qty', '2' );
		$this->factories->rule( array( 'actions' => array( array( 'action' => 'min_quantity', 'value' => 5 ), array( 'action' => 'override_product_limits', 'value' => true ) ) ) );

		$this->assertSame( 5, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: a matching rule replaces every product limit, leaving those it does not set at 0.
	// Breaks: a rule merging over the global limits.
	// Why: a rule that sets only a minimum would inherit a maximum the owner never chose for it.
	public function testARuleReplacesEveryProductLimit(): void {
		update_option( 'wcmmq_max_qty', '9' );
		$product = $this->factories->simple_product();
		$this->factories->rule( array( 'actions' => array( array( 'action' => 'min_quantity', 'value' => 2 ), array( 'action' => 'min_total', 'value' => 15.5 ) ) ) );

		$limits = $this->limits( $product->get_id() );
		$this->assertEquals( array( 0, 2, 0, 15.5, 0 ), array( $limits['step'], $limits['min_qty'], $limits['max_qty'], $limits['min_total'], $limits['max_total'] ) );
	}

	// Tests: a rule that sets no limit, only a switch, leaves the product to its category and global limits.
	// Breaks: a matched rule returning its zeros before the category and global limits.
	// Why: a "combine variations" rule would take every limit off the products it matches.
	public function testARuleWithOnlyASwitchKeepsTheOtherLimits(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$product = $this->factories->simple_product();
		$this->factories->rule( array( 'actions' => array( array( 'action' => 'combine_variations', 'value' => true ) ) ) );

		$this->assertSame( 2, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: a rule that ignores category limits for one product leaves the limits of another product's category in place.
	// Breaks: the ignore check reading the whole cart instead of the product.
	// Why: one product in the cart would switch off every category limit.
	public function testIgnoreCategoryLimitsCoversOnlyTheRulesProducts(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_qty' => '5' ) );
		$ignored  = $this->factories->simple_product();
		$other    = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$this->factories->rule( array( 'conditions' => $this->all( $this->row( 'product', 'includes', array( (string) $ignored->get_id() ) ) ), 'actions' => array( array( 'action' => 'ignore_category_limits', 'value' => true ) ) ) );

		$this->add_to_cart( $ignored->get_id(), 1 );
		$this->add_to_cart( $other->get_id(), 1 );

		$this->assertCount( 1, $this->check_cart() );
	}

	// Tests: an order rule replaces the order limits.
	// Breaks: apply_cart_limits not asking the order rules.
	// Why: order limits set by a rule (L11 after conversion) would never apply.
	public function testAnOrderRuleReplacesTheOrderLimits(): void {
		update_option( 'wcmmq_max_cart_qty', '99' );
		$this->factories->rule( array( 'actions' => array( array( 'action' => 'min_order_quantity', 'value' => 3 ), array( 'action' => 'min_order_total', 'value' => 40 ) ) ) );

		$this->assertSame( array( 'min_qty' => 3, 'max_qty' => 0, 'min_total' => 40.0, 'max_total' => 0.0, 'rule' => 'rule' ), wcmmq_get_cart_limits() );
	}

	// -- Count together -------------------------------------------------------

	// Tests: products a count-together rule matches are checked as one quantity at checkout, and not one by one.
	// Breaks: check_products grouping the items by product instead of by rule.
	// Why: a mixed case of six (R03) would refuse every bottle under six.
	public function testCountTogetherChecksTheMatchingProductsAsOne(): void {
		$category = $this->factories->category();
		$red      = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$white    = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$this->factories->rule(
			array(
				'name'       => 'Mixed case',
				'conditions' => $this->all( $this->row( 'category', 'includes', array( (string) $category ) ) ),
				'actions'    => array( array( 'action' => 'min_quantity', 'value' => 6 ), array( 'action' => 'count_together', 'value' => true ) ),
			)
		);

		$this->assertTrue( $this->validate( $red->get_id(), 3 ) );
		$this->add_to_cart( $red->get_id(), 3 );
		$this->add_to_cart( $white->get_id(), 2 );
		$this->assertCount( 1, $this->check_cart() );
		$this->assertStringContainsString( 'Mixed case', $this->check_cart()[0] );

		wc_clear_notices();
		$this->add_to_cart( $white->get_id(), 3 );
		$this->assertSame( array(), $this->check_cart() );
	}

	// Tests: count together adds up only the items whose first matching rule it is.
	// Breaks: the together total taking items a higher-priority rule holds.
	// Why: a product under its own rule would fill another rule's case and skip its own check.
	public function testCountTogetherLeavesItemsOfAHigherRule(): void {
		$category = $this->factories->category();
		$red      = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$white    = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$this->factories->rule( array( 'priority' => 1, 'conditions' => $this->all( $this->row( 'product', 'includes', array( (string) $white->get_id() ) ) ), 'actions' => array( array( 'action' => 'min_quantity', 'value' => 1 ) ) ) );
		$this->factories->rule(
			array(
				'priority'   => 2,
				'name'       => 'Mixed case',
				'conditions' => $this->all( $this->row( 'category', 'includes', array( (string) $category ) ) ),
				'actions'    => array( array( 'action' => 'min_quantity', 'value' => 6 ), array( 'action' => 'count_together', 'value' => true ) ),
			)
		);

		$this->add_to_cart( $red->get_id(), 3 );
		$this->add_to_cart( $white->get_id(), 3 );

		$this->assertCount( 1, $this->check_cart() );
	}

	// -- Performance ----------------------------------------------------------

	// Tests: with 500 rules, the limits of a 20-line cart are worked out with no query per line once the rules are loaded, and loading them takes two queries.
	// Breaks: get_rules querying per call, or meta not primed with the posts.
	// Why: the leader reads rule meta per cart line on every totals run; a large store's cart would slow to a crawl.
	public function testFiveHundredRulesCostNoQueryPerCartLine(): void {
		global $wpdb;
		$rules = wc_min_max_quantities()->rules;
		for ( $i = 0; $i < 500; $i++ ) {
			$this->factories->rule( array( 'priority' => $i, 'conditions' => $this->all( $this->row( 'user_role', 'includes', array( 'wholesale' ) ) ), 'actions' => array( array( 'action' => 'min_quantity', 'value' => 6 ) ) ) );
		}
		$ids = array();
		for ( $i = 0; $i < 20; $i++ ) {
			$ids[] = $this->factories->simple_product()->get_id();
		}

		wp_cache_flush();
		wp_load_alloptions();
		$before = $wpdb->num_queries;
		$rules->get_rules();
		$this->assertLessThanOrEqual( 2, $wpdb->num_queries - $before );

		foreach ( $ids as $id ) {
			wc_min_max_quantities()->limits->get_product_limits( $id );
			wp_cache_delete( "wcmmq-{$id}-0", 'wc-min-max-quantities' );
		}
		$before = $wpdb->num_queries;
		foreach ( $ids as $id ) {
			wc_min_max_quantities()->limits->get_product_limits( $id );
		}
		$this->assertSame( 0, $wpdb->num_queries - $before );
	}
}

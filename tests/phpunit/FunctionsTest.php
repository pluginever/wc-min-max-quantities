<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

/**
 * Tests for the deprecated functions, which answer from the limits service.
 */
class FunctionsTest extends TestCase {

	/*
	|--------------------------------------------------------------------------
	| Product limits
	|--------------------------------------------------------------------------
	*/

	// Tests: a product without its own limits gets the store-wide minimum, maximum and step, marked as the global rule.
	// Breaks: the global options renamed or no longer read, or the rule label changed.
	// Why: the General tab is the only limit most stores set; ignoring it lets every quantity through.
	public function testAProductWithoutOverrideUsesTheGlobalLimits(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 2, 'max_qty' => 9, 'step' => 3 ) );

		$this->assertSame(
			array( 'step' => 3, 'min_qty' => 2, 'max_qty' => 9, 'rule' => 'global', 'min_total' => 0, 'max_total' => 0 ),
			wcmmq_get_product_limits( $product->get_id() )
		);
	}

	// Tests: with nothing saved, a product gets minimum 1, step 1 and no maximum.
	// Breaks: the option defaults changed.
	// Why: a fresh install must not block any quantity a shopper picks.
	public function testAFreshStoreHasMinimumOneStepOneAndNoMaximum(): void {
		$product = $this->factories->simple_product();
		delete_option( 'wcmmq_min_qty' );
		delete_option( 'wcmmq_max_qty' );
		delete_option( 'wcmmq_step' );
		wp_cache_flush();

		$limits = wcmmq_get_product_limits( $product->get_id() );

		$this->assertSame( array( 1, 0, 1 ), array( $limits['min_qty'], $limits['max_qty'], $limits['step'] ) );
	}

	// Tests: a product with Override Global ticked gets its own limits and the global ones are ignored.
	// Breaks: the _wcmmq_enable check or the product meta keys renamed.
	// Why: the product screen promises "Global Min/Max rules will be overridden by local settings if checked".
	public function testAProductWithOverrideUsesItsOwnLimits(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 2, 'max_qty' => 9, 'step' => 3 ) );
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => 5, 'max_qty' => 20, 'step' => 5 ) );

		$limits = wcmmq_get_product_limits( $product->get_id() );

		$this->assertSame( array( 5, 20, 5, 'product' ), array( $limits['min_qty'], $limits['max_qty'], $limits['step'], $limits['rule'] ) );
	}

	// Tests: product limits saved while Override Global is unticked are ignored.
	// Breaks: reading the product meta without checking the override box.
	// Why: unticking the box is how a store owner sends a product back to the store-wide rule.
	public function testProductLimitsAreIgnoredWhenOverrideIsOff(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 2 ) );
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => 5 ) );
		update_post_meta( $product->get_id(), '_wcmmq_enable', 'no' );
		wp_cache_flush();

		$this->assertSame( 2, wcmmq_get_product_limits( $product->get_id() )['min_qty'] );
	}

	// Tests: a variation gets the limits of its parent product in the free plugin, not limits stored on the variation.
	// Breaks: the free plugin starting to read variation meta.
	// Why: variation limits are a Pro feature; free must give every variation the parent's rule.
	public function testAVariationGetsTheLimitsOfItsParent(): void {
		$product   = $this->factories->variable_product( 2 );
		$variation = $product->get_children()[0];
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => 4 ) );
		$this->set_product_limits( $variation, array( 'min_qty' => 9 ) );

		$this->assertSame( 4, wcmmq_get_product_limits( $product->get_id(), $variation )['min_qty'] );
	}

	// Tests: wc_min_max_quantities_product_limits receives the limits, product and variation ids, and what it returns is used.
	// Breaks: the filter removed, renamed, or its arguments changed.
	// Why: the Pro add-on sets category, variation and role limits through this filter.
	public function testTheProductLimitsFilterReceivesAndReplacesTheLimits(): void {
		$product = $this->factories->simple_product();
		$seen    = array();
		add_filter(
			'wc_min_max_quantities_product_limits',
			function ( $limits, $product_id, $variation_id ) use ( &$seen ) {
				$seen              = array( $limits['rule'], $product_id, $variation_id );
				$limits['max_qty'] = 7;
				return $limits;
			},
			10,
			3
		);

		$this->assertSame( 7, wcmmq_get_product_limits( $product->get_id(), 0 )['max_qty'] );
		$this->assertSame( array( 'global', $product->get_id(), 0 ), $seen );
	}

	// Tests: an id that is not a product falls back to the global limits instead of failing.
	// Breaks: dereferencing the missing product.
	// Why: a deleted product can still sit in a saved cart.
	public function testAMissingProductFallsBackToTheGlobalLimits(): void {
		$this->set_global_limits( array( 'min_qty' => 2 ) );

		$this->assertSame( 'global', wcmmq_get_product_limits( 999999 )['rule'] );
	}

	/*
	|--------------------------------------------------------------------------
	| Excluded products
	|--------------------------------------------------------------------------
	*/

	// Tests: a product with Exclude Min/Max Rule ticked is excluded, and one without is not.
	// Breaks: the _wcmmq_disable meta key renamed or the 'yes' check changed.
	// Why: the readme promises "You can ignore the minimum/maximum rules for any specific product".
	public function testAProductIsExcludedOnlyWhenTheBoxIsTicked(): void {
		$excluded = $this->factories->simple_product();
		$normal   = $this->factories->simple_product();
		update_post_meta( $excluded->get_id(), '_wcmmq_disable', 'yes' );
		update_post_meta( $normal->get_id(), '_wcmmq_disable', 'no' );

		$this->assertTrue( wcmmq_is_product_excluded( $excluded->get_id() ) );
		$this->assertFalse( wcmmq_is_product_excluded( $normal->get_id() ) );
	}

	// Tests: a variation is excluded when either it or its parent is excluded.
	// Breaks: dropping the variation check or the parent fallback.
	// Why: Pro stores exclude single variations; the parent's box must still cover every variation.
	public function testAVariationIsExcludedByItselfOrByItsParent(): void {
		$product = $this->factories->variable_product( 2 );
		list( $first, $second ) = $product->get_children();
		update_post_meta( $first, '_wcmmq_disable', 'yes' );

		$this->assertTrue( wcmmq_is_product_excluded( $product->get_id(), $first ) );
		$this->assertFalse( wcmmq_is_product_excluded( $product->get_id(), $second ) );

		update_post_meta( $product->get_id(), '_wcmmq_disable', 'yes' );
		$this->assertTrue( wcmmq_is_product_excluded( $product->get_id(), $second ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Cart limits
	|--------------------------------------------------------------------------
	*/

	// Tests: the cart limits are the four order options, the amounts with their decimals.
	// Breaks: an option renamed or a key of the returned array renamed.
	// Why: the order minimum and maximum are free features listed in the readme.
	public function testTheCartLimitsAreTheFourOrderOptions(): void {
		$this->set_global_limits( array( 'min_cart_qty' => 2, 'max_cart_qty' => 10, 'min_cart_total' => 50, 'max_cart_total' => 500 ) );

		$this->assertSame(
			array( 'min_qty' => 2, 'max_qty' => 10, 'min_total' => 50.0, 'max_total' => 500.0 ),
			wcmmq_get_cart_limits()
		);
	}

	// Tests: wc_min_max_quantities_cart_limits receives the four limits and what it returns is used.
	// Breaks: the filter removed or renamed.
	// Why: the Pro add-on sets role-based order limits through this filter.
	public function testTheCartLimitsFilterReplacesTheLimits(): void {
		$this->set_global_limits( array( 'min_cart_qty' => 2 ) );
		add_filter(
			'wc_min_max_quantities_cart_limits',
			static function ( $limits ) {
				$limits['min_qty'] += 3;
				return $limits;
			}
		);

		$this->assertSame( 5, wcmmq_get_cart_limits()['min_qty'] );
	}

	/*
	|--------------------------------------------------------------------------
	| Allow combination
	|--------------------------------------------------------------------------
	*/

	// Tests: allow-combination is on only when the product meta says yes, is off for a missing product, and the filter decides last.
	// Breaks: the _wcmmq_allow_combination key renamed or wc_min_max_quantities_allow_combination removed.
	// Why: the Pro add-on turns on combined variation rules through this meta and filter.
	public function testAllowCombinationFollowsTheMetaAndTheFilter(): void {
		$product = $this->factories->simple_product();
		$this->assertFalse( wcmmq_is_allow_combination( $product->get_id() ) );
		$this->assertFalse( wcmmq_is_allow_combination( 999999 ) );

		$product->update_meta_data( '_wcmmq_allow_combination', 'yes' );
		$product->save();
		$this->assertTrue( wcmmq_is_allow_combination( $product->get_id() ) );

		add_filter( 'wc_min_max_quantities_allow_combination', '__return_false' );
		$this->assertFalse( wcmmq_is_allow_combination( $product->get_id() ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Cart helpers
	|--------------------------------------------------------------------------
	*/

	// Tests: the cart quantity and total of a variable product add up its variations, or give one variation's line alone.
	// Breaks: the product id or variation id comparison changed.
	// Why: limits on a variable product count every variation the shopper picked.
	public function testCartQuantityAndTotalSumVariationsTowardTheParent(): void {
		$product = $this->factories->variable_product( 2 );
		list( $first, $second ) = $product->get_children();
		$this->cart()->add_to_cart( $product->get_id(), 2, $first );
		$this->cart()->add_to_cart( $product->get_id(), 3, $second );
		$this->cart()->calculate_totals();

		$this->assertSame( 5, wcmmq_get_cart_quantity( $product->get_id() ) );
		$this->assertSame( 3, wcmmq_get_cart_quantity( $second, true ) );
		$this->assertEquals( 80, wcmmq_get_cart_total( $product->get_id() ) );
		$this->assertEquals( 20, wcmmq_get_cart_total( $first, true ) );
		$this->assertSame( 0, wcmmq_get_cart_quantity( 999999 ) );
	}

	// Tests: child categories come before top-level ones, and a missing product has none.
	// Breaks: the order of the merge changed.
	// Why: the Pro add-on applies the first category's rule, so the most specific category must win.
	public function testProductCategoriesListChildrenBeforeParents(): void {
		$parent  = $this->factories->category( 'Parent' );
		$child   = $this->factories->category( 'Child', $parent );
		$product = $this->factories->simple_product( array( 'category_ids' => array( $parent, $child ) ) );

		$this->assertSame( array( $child, $parent ), array_map( 'intval', wcmmq_get_product_categories( $product->get_id() ) ) );
		$this->assertSame( array(), wcmmq_get_product_categories( 999999 ) );
	}

	// Tests: a cart notice is added once, tagged as ours, and an empty message adds nothing.
	// Breaks: the duplicate check or the source tag removed.
	// Why: output_errors() picks our notices by the source tag; a repeated check would show the same error twice.
	public function testACartNoticeIsAddedOnceAndTaggedAsOurs(): void {
		wcmmq_add_cart_notice( 'Too many.' );
		wcmmq_add_cart_notice( 'Too many.' );
		wcmmq_add_cart_notice( '' );

		$notices = wc_get_notices( 'error' );
		$this->assertCount( 1, $notices );
		$this->assertSame( 'wcmmq', $notices[0]['data']['source'] );
	}

	// Tests: a filter that answers false or null means no limits, as it did in 2.4.6.
	// Breaks: get_product_limits() or get_cart_limits() returning what the filter gave without checking it is an array.
	// Why: a store with such a snippet would get a fatal error on every shop, product and cart page.
	public function testAFilterThatAnswersFalseMeansNoLimits(): void {
		$product = $this->factories->simple_product();
		add_filter( 'wc_min_max_quantities_product_limits', '__return_false', 30 );
		add_filter( 'wc_min_max_quantities_cart_limits', '__return_null', 30 );

		$this->assertSame( array(), wcmmq_get_product_limits( $product->get_id() ) );
		$this->assertSame( array(), wcmmq_get_cart_limits() );
	}
}

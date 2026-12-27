<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;


/**
 * Tests for the limits Pro resolves and enforces in the cart.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class CartTest extends TestCase {

	/**
	 * Set every notice text to a known template so a test can read what the shopper sees.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		update_option( 'wcmmq_min_qty_notice', 'min {product_name} {min_qty}' );
		update_option( 'wcmmq_max_qty_notice', 'max {product_name} {max_qty}' );
	}

	/**
	 * A variable product whose first variation overrides the limits.
	 *
	 * @param array $variation_meta Variation meta keyed without the _wcmmq_ prefix.
	 * @return array{0:int,1:int} Parent ID and variation ID.
	 */
	protected function variation_with( array $variation_meta ): array {
		$product   = $this->factories->variable_product( 2 );
		$variation = $product->get_children()[0];
		update_post_meta( $variation, '_wcmmq_enable', 'yes' );
		foreach ( $variation_meta as $key => $value ) {
			update_post_meta( $variation, '_wcmmq_' . $key, $value );
		}

		return array( $product->get_id(), $variation );
	}

	// -- Hooks --------------------------------------------------------------

	// Tests: Pro takes the add to cart and cart checks from free: free's two static callbacks are gone (Pro's own run in every cart test below).
	// Breaks: free renaming its Cart class or methods, or changing their priority, so Pro's remove_* misses them.
	// Why: both sets would run and a shopper would see every limit notice twice, or free's would block what Pro allows.
	public function testProReplacesFreeCartChecks(): void {
		$this->assertFalse( has_filter( 'woocommerce_add_to_cart_validation', 'PluginEver\\MinMaxQuantities\\Cart::add_to_cart_validation' ) );
		$this->assertFalse( has_action( 'woocommerce_check_cart_items', 'PluginEver\\MinMaxQuantities\\Cart::check_cart_items' ) );
	}

	// Tests: Pro's add to cart check refuses a quantity over the maximum, and its cart check flags one under the minimum.
	// Breaks: add_to_cart_validation or check_cart_items no longer hooked, or hooked to the wrong action.
	// Why: no Pro limit would be enforced in the cart.
	public function testProCartChecksEnforce(): void {
		update_option( 'wcmmq_min_qty', '3' );
		update_option( 'wcmmq_max_qty', '5' );
		$product = $this->factories->simple_product( array( 'name' => 'Widget' ) );

		wp_cache_flush();
		$this->assertFalse( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 6, 0 ) );
		wc_clear_notices();
		$this->add_to_cart( $product->get_id(), 2 );
		wp_cache_flush();
		do_action( 'woocommerce_check_cart_items' );
		$this->assertSame( array( 'min ' . $product->get_formatted_name() . ' 3' ), $this->notices() );
	}

	// Tests: the product limits filter gives a signed-in customer the limits of their role.
	// Breaks: set_product_limits no longer hooked to wc_min_max_quantities_product_limits.
	// Why: role limits (S04) would never reach a product.
	public function testProductLimitsFilterAppliesRoleLimits(): void {
		$product = $this->factories->simple_product();
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12' ) );
		$this->factories->sign_in( 'customer' );
		$limits = array( 'step' => 0, 'min_qty' => 2, 'max_qty' => 0, 'rule' => 'global', 'min_total' => 0, 'max_total' => 0 );

		$limits = apply_filters( 'wc_min_max_quantities_product_limits', $limits, $product->get_id(), 0 );
		$this->assertEquals( 12, $limits['min_qty'] );
	}

	// Tests: limits that come from a converted role say they came from a rule.
	// Breaks: the rule key lost when a rule's limits are applied.
	// Why: anything that explains a limit (the limits list, M5's Debug Bar) would not know where it came from.
	public function testRoleLimitsNameTheirRule(): void {
		$product = $this->factories->simple_product();
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12' ) );
		$this->factories->sign_in( 'customer' );
		$limits = array( 'step' => 0, 'min_qty' => 2, 'max_qty' => 0, 'rule' => 'global', 'min_total' => 0, 'max_total' => 0 );

		$limits = apply_filters( 'wc_min_max_quantities_product_limits', $limits, $product->get_id(), 0 );
		$this->assertSame( 'rule', $limits['rule'] );
	}

	// Tests: the cart limits filter gives a signed-in customer the cart limits of their role.
	// Breaks: apply_cart_limits no longer hooked to wc_min_max_quantities_cart_limits.
	// Why: role cart limits would never apply.
	public function testCartLimitsFilterAppliesRoleCartLimits(): void {
		$this->factories->role_limits( 'customer', array( 'min_cart_qty' => '4' ) );
		$this->factories->sign_in( 'customer' );
		$limits = array( 'min_qty' => 0, 'max_qty' => 0, 'min_total' => 0, 'max_total' => 0, 'rule' => 'global' );

		$limits = apply_filters( 'wc_min_max_quantities_cart_limits', $limits );
		$this->assertSame( array( 4, 'rule' ), array( $limits['min_qty'], $limits['rule'] ) );
	}

	// Tests: the category limits filter drops category limits for a role set to ignore them, and keeps them otherwise.
	// Breaks: apply_category_limits no longer hooked to wc_min_max_quantities_pro_category_limits.
	// Why: a role told to ignore category limits would still be held to them.
	public function testCategoryLimitsFilterHonoursRoleIgnore(): void {
		$this->factories->sign_in( 'customer' );
		$this->assertSame( array( 'min_qty' => 3 ), apply_filters( 'wc_min_max_quantities_pro_category_limits', array( 'min_qty' => 3 ), 1 ) );

		$this->factories->role_limits( 'customer', array( 'ignore_cat_limits' => 'yes' ) );
		$this->assertFalse( apply_filters( 'wc_min_max_quantities_pro_category_limits', array( 'min_qty' => 3 ), 1 ) );
	}

	// Tests: the category limits filter of 1.0.0 to 1.3.2 still changes the limits, with a deprecation notice.
	// Breaks: its name missing from the deprecated filters map.
	// Why: a store's own code for this filter would stop working without a word.
	public function testOldCategoryLimitsFilterStillWorks(): void {
		$this->setExpectedDeprecated( 'wc_min_max_quantity_pro_category_limits' );
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_qty' => '3' ) );
		add_filter( 'wc_min_max_quantity_pro_category_limits', static function ( $limits, $category_id ) use ( $category ) {
			return $category === $category_id ? array_merge( $limits, array( 'min_qty' => 7.0 ) ) : $limits;
		}, 10, 2 );

		$this->assertSame( 7.0, wc_min_max_quantities()->pro_limits->get_category_limits( $category )['min_qty'] );
	}

	// Tests: the allow combination filter turns on for a role set to allow it, and passes the value through otherwise.
	// Breaks: maybe_allow_combination no longer hooked to wc_min_max_quantities_allow_combination.
	// Why: a role allowed to combine variations would still be held to per-variation limits.
	public function testAllowCombinationFilterForRole(): void {
		$this->factories->sign_in( 'customer' );
		$this->assertFalse( apply_filters( 'wc_min_max_quantities_allow_combination', false, 1 ) );

		$this->factories->role_limits( 'customer', array( 'allow_combination' => 'yes' ) );
		$this->assertTrue( apply_filters( 'wc_min_max_quantities_allow_combination', false, 1 ) );
	}

	// -- Precedence (set_product_limits) ------------------------------------

	// Tests: with nothing overridden, the product gets the store-wide limits, rule global.
	// Breaks: set_product_limits dropping its global fallback or reading other option names.
	// Why: a store relying only on the general tab would enforce nothing.
	public function testProductWithoutOverridesGetsGlobalLimits(): void {
		update_option( 'wcmmq_min_qty', '2' );
		update_option( 'wcmmq_max_qty', '9' );
		update_option( 'wcmmq_step', '1' );
		update_option( 'wcmmq_min_total', '5' );
		update_option( 'wcmmq_max_total', '499.99' );
		$product = $this->factories->simple_product();

		$this->assertSame(
			array( 'step' => 1, 'min_qty' => 2, 'max_qty' => 9, 'rule' => 'global', 'min_total' => 5.0, 'max_total' => 499.99 ),
			$this->limits( $product->get_id() )
		);
	}

	// Tests: category defaults beat global defaults.
	// Breaks: the category loop moving after the global fallback, or reading another term meta key.
	// Why: category defaults (L09) would never apply.
	public function testCategoryDefaultsBeatGlobalLimits(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$category = $this->factories->category( array( 'product_limits' => 'yes', 'min_qty' => 4, 'max_qty' => 8, 'step' => 2, 'min_total' => 10, 'max_total' => 90 ) );
		$product  = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );

		$limits = $this->limits( $product->get_id() );
		$this->assertSame( 'category', $limits['rule'] );
		$this->assertSame( array( 2, 4, 8, 10.0, 90.0 ), array( $limits['step'], $limits['min_qty'], $limits['max_qty'], $limits['min_total'], $limits['max_total'] ) );
	}

	// Tests: a product that ignores category rules falls back to the global limits.
	// Breaks: set_product_limits not reading _wcmmq_ignore_category_rules.
	// Why: the per-product "Ignore Category limits" switch would do nothing.
	public function testProductIgnoringCategoryRulesGetsGlobalLimits(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$category = $this->factories->category( array( 'product_limits' => 'yes', 'min_qty' => 4 ) );
		$product  = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		update_post_meta( $product->get_id(), '_wcmmq_ignore_category_rules', 'yes' );

		$limits = $this->limits( $product->get_id() );
		$this->assertSame( 'global', $limits['rule'] );
		$this->assertSame( 2, $limits['min_qty'] );
	}

	// Tests: the product override beats the category defaults, with Pro's min and max total.
	// Breaks: the product override check moving after the category loop.
	// Why: a product set to its own limits would get its category's instead.
	public function testProductOverrideBeatsCategoryDefaults(): void {
		$category = $this->factories->category( array( 'product_limits' => 'yes', 'min_qty' => 4 ) );
		$product  = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		foreach ( array( 'enable' => 'yes', 'min_qty' => 3, 'max_qty' => 6, 'step' => 3, 'min_total' => 20, 'max_total' => 60 ) as $key => $value ) {
			update_post_meta( $product->get_id(), '_wcmmq_' . $key, $value );
		}

		$this->assertSame(
			array( 'step' => 3, 'min_qty' => 3, 'max_qty' => 6, 'rule' => 'product', 'min_total' => 20.0, 'max_total' => 60.0 ),
			$this->limits( $product->get_id() )
		);
	}

	// Tests: a variation's own limits beat its parent product's override.
	// Breaks: the variation check moving after the product override, or reading the parent's meta.
	// Why: variation limits (L07) would never apply to a product that also has limits.
	public function testVariationOverrideBeatsProductOverride(): void {
		list( $product_id, $variation_id ) = $this->variation_with( array( 'min_qty' => 5, 'max_qty' => 10, 'step' => 5 ) );
		update_post_meta( $product_id, '_wcmmq_enable', 'yes' );
		update_post_meta( $product_id, '_wcmmq_min_qty', 2 );

		$limits = $this->limits( $product_id, $variation_id );
		$this->assertSame( 'variation', $limits['rule'] );
		$this->assertSame( array( 5, 5, 10 ), array( $limits['step'], $limits['min_qty'], $limits['max_qty'] ) );
	}

	// Tests: with allow combination on, a variation's override is ignored and the parent's limits apply.
	// Breaks: set_product_limits ignoring wcmmq_is_allow_combination().
	// Why: L17 promises the parent's rule across all variations unless combination is off.
	public function testAllowCombinationUsesParentLimitsOverVariation(): void {
		list( $product_id, $variation_id ) = $this->variation_with( array( 'min_qty' => 5 ) );
		update_post_meta( $product_id, '_wcmmq_enable', 'yes' );
		update_post_meta( $product_id, '_wcmmq_min_qty', 2 );
		update_post_meta( $product_id, '_wcmmq_allow_combination', 'yes' );

		$limits = $this->limits( $product_id, $variation_id );
		$this->assertSame( 'product', $limits['rule'] );
		$this->assertSame( 2, $limits['min_qty'] );
	}

	// Tests: a signed-in shopper whose role has store-wide limits gets the role's limits over a variation's.
	// Breaks: the role check moving below the variation check, or not reading the user's role.
	// Why: wholesale roles (L11) would be held to retail limits.
	public function testRoleLimitsBeatVariationOverride(): void {
		list( $product_id, $variation_id ) = $this->variation_with( array( 'min_qty' => 5 ) );
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12', 'max_qty' => '24', 'step' => '6' ) );
		$this->factories->sign_in( 'customer' );

		$limits = $this->limits( $product_id, $variation_id );
		$this->assertEquals( array( 6, 12, 24 ), array( $limits['step'], $limits['min_qty'], $limits['max_qty'] ) );
	}

	// Tests: role limits typed to categories apply to a product in one of them.
	// Breaks: the category intersect in set_product_limits.
	// Why: a role limited to one category would get those limits nowhere.
	public function testRoleLimitsForCategoriesApplyToProductInCategory(): void {
		$category = $this->factories->category();
		$product  = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$this->factories->role_limits( 'customer', array( 'limit_type' => 'categories', 'category_ids' => array( $category ), 'min_qty' => '7' ) );
		$this->factories->sign_in( 'customer' );

		$this->assertEquals( 7, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: role limits typed to products apply to a listed product, and a product not listed gets every limit 0.
	// Breaks: the product id check, or the fall-through that clears the limits.
	// Why: pins today's behaviour: a role with limits for other products has no limits at all on this one, not the product or global limits.
	public function testRoleLimitsForProductsApplyToListedProductAndClearOthers(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$listed   = $this->factories->simple_product();
		$unlisted = $this->factories->simple_product();
		$this->factories->role_limits( 'customer', array( 'limit_type' => 'products', 'product_ids' => array( $listed->get_id() ), 'min_qty' => '7' ) );
		$this->factories->sign_in( 'customer' );

		$this->assertEquals( 7, $this->limits( $listed->get_id() )['min_qty'] );
		$this->assertEquals( array( 'step' => 0, 'min_qty' => 0, 'max_qty' => 0, 'rule' => 'rule', 'min_total' => 0, 'max_total' => 0 ), $this->limits( $unlisted->get_id() ) );
	}

	// Tests: a guest gets the product's limits even when a role has limits, and no PHP notice is raised.
	// Breaks: set_product_limits reading role limits without the is_user_logged_in() guard.
	// Why: every guest visit would warn or apply a role's limits to shoppers who are not signed in.
	public function testGuestIgnoresRoleLimits(): void {
		update_option( 'wcmmq_min_qty', '2' );
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12' ) );
		wp_set_current_user( 0 );
		$product = $this->factories->simple_product();

		$limits = $this->limits( $product->get_id() );
		$this->assertSame( 'global', $limits['rule'] );
		$this->assertSame( 2, $limits['min_qty'] );
	}

	// -- Filters ------------------------------------------------------------

	// Tests: role cart limits replace the order limits for a signed-in shopper.
	// Breaks: apply_cart_limits not reading min_cart_qty and the other cart keys.
	// Why: role order limits (L11) would never apply.
	public function testRoleCartLimitsReplaceOrderLimits(): void {
		update_option( 'wcmmq_min_cart_qty', '1' );
		$this->factories->role_limits( 'customer', array( 'min_cart_qty' => '10', 'max_cart_qty' => '50', 'min_cart_total' => '100', 'max_cart_total' => '900' ) );
		$this->factories->sign_in( 'customer' );

		$this->assertSame( array( 'min_qty' => 10, 'max_qty' => 50, 'min_total' => 100.0, 'max_total' => 900.0, 'rule' => 'rule' ), wcmmq_get_cart_limits() );
	}

	// Tests: with a coupon applied, the minimum order total becomes the "minimum total after discount" setting.
	// Breaks: apply_cart_limits not checking applied coupons.
	// Why: L13 would never apply.
	public function testCouponSwitchesMinimumOrderTotalToAfterDiscount(): void {
		update_option( 'wcmmq_min_cart_total', '20' );
		update_option( 'wcmmq_min_total_after_discount', '49.99' );
		$this->assertSame( 20.0, wcmmq_get_cart_limits()['min_total'] );

		$this->add_to_cart( $this->factories->simple_product()->get_id(), 1 );
		$this->coupon( 'save10' );
		$this->assertSame( 49.99, wcmmq_get_cart_limits()['min_total'] );
	}

	// Tests: a role that ignores category limits gets no category limits.
	// Breaks: apply_category_limits returning the limits whatever the role says.
	// Why: the role's "ignore category limits" switch would do nothing.
	public function testRoleIgnoringCategoryLimitsGetsNone(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_qty' => 3 ) );
		$this->assertSame( 3, wcmmq_pro_get_category_limits( $category )['min_qty'] );

		$this->factories->role_limits( 'customer', array( 'ignore_cat_limits' => 'yes' ) );
		$this->factories->sign_in( 'customer' );
		$this->assertFalse( wcmmq_pro_get_category_limits( $category ) );
	}

	// Tests: a role's allow-combination switch turns combination on for every product, and off leaves the product's own setting.
	// Breaks: maybe_allow_combination returning the role value when it is off, or ignoring it when on.
	// Why: role combination would never apply, or would overrule products set to combine.
	public function testRoleAllowCombination(): void {
		$product = $this->factories->variable_product( 2 );
		$this->factories->sign_in( 'customer' );

		$this->factories->role_limits( 'customer', array( 'allow_combination' => 'no' ) );
		$this->assertFalse( wcmmq_is_allow_combination( $product->get_id() ) );
		update_post_meta( $product->get_id(), '_wcmmq_allow_combination', 'yes' );
		$this->assertTrue( wcmmq_is_allow_combination( $product->get_id() ) );

		delete_post_meta( $product->get_id(), '_wcmmq_allow_combination' );
		$this->factories->role_limits( 'customer', array( 'allow_combination' => 'yes' ) );
		$this->assertTrue( wcmmq_is_allow_combination( $product->get_id() ) );
	}

	// -- Add to cart --------------------------------------------------------

	// Tests: adding to the cart is refused one above the maximum quantity, allowed at and one below, counting what is already in the cart.
	// Breaks: the max_qty comparison or the loop adding the cart quantity.
	// Why: shoppers could add past the maximum, or be refused at it.
	public function testAddToCartMaximumQuantity(): void {
		update_option( 'wcmmq_max_qty', '3' );
		$product = $this->factories->simple_product( array( 'name' => 'Widget' ) );

		$this->assertTrue( $this->validate( $product->get_id(), 2 ) );
		$this->assertTrue( $this->validate( $product->get_id(), 3 ) );
		$this->assertSame( array(), $this->notices() );
		$this->assertFalse( $this->validate( $product->get_id(), 4 ) );
		$this->assertSame( array( 'max ' . $product->get_formatted_name() . ' 3' ), $this->notices() );

		wc_clear_notices();
		$this->add_to_cart( $product->get_id(), 2 );
		$this->assertFalse( $this->validate( $product->get_id(), 2 ) );
	}

	// Tests: adding to the cart in a quantity that is not a multiple of the step is refused.
	// Breaks: the step modulo check.
	// Why: shoppers could buy outside the pack size.
	public function testAddToCartStep(): void {
		update_option( 'wcmmq_step', '3' );
		update_option( 'wcmmq_step_notice', 'step {product_name} {step}' );
		$product = $this->factories->simple_product( array( 'name' => 'Widget' ) );

		$this->assertFalse( $this->validate( $product->get_id(), 2 ) );
		$this->assertTrue( $this->validate( $product->get_id(), 3 ) );
		$this->assertFalse( $this->validate( $product->get_id(), 4 ) );
		$this->assertSame( array( 'step ' . $product->get_formatted_name() . ' 3' ), $this->notices() );
	}

	// Tests: adding to the cart is refused when the product total goes one step above the maximum total.
	// Breaks: the max_total comparison on price times quantity.
	// Why: L08's maximum amount per product would not hold.
	public function testAddToCartMaximumProductTotal(): void {
		update_option( 'wcmmq_max_total', '30' );
		$product = $this->factories->simple_product( array( 'regular_price' => '10' ) );

		$this->assertTrue( $this->validate( $product->get_id(), 2 ) );
		$this->assertTrue( $this->validate( $product->get_id(), 3 ) );
		$this->assertFalse( $this->validate( $product->get_id(), 4 ) );
	}

	// Tests: an excluded product or a product set to combine skips the add to cart check.
	// Breaks: the early return in add_to_cart_validation.
	// Why: excluded products (L12) would still be limited.
	public function testAddToCartSkipsExcludedAndCombinedProducts(): void {
		update_option( 'wcmmq_max_qty', '1' );
		$excluded = $this->factories->simple_product();
		update_post_meta( $excluded->get_id(), '_wcmmq_disable', 'yes' );
		$combined = $this->factories->variable_product( 2 );
		update_post_meta( $combined->get_id(), '_wcmmq_allow_combination', 'yes' );

		$this->assertTrue( $this->validate( $excluded->get_id(), 5 ) );
		$this->assertTrue( $this->validate( $combined->get_id(), 5, $combined->get_children()[0] ) );
	}

	// Tests: a variation's own maximum is enforced on add to cart.
	// Breaks: add_to_cart_validation not passing the variation to wcmmq_get_product_limits().
	// Why: variation limits (L07) would be skipped on the product page.
	public function testAddToCartVariationMaximum(): void {
		list( $product_id, $variation_id ) = $this->variation_with( array( 'max_qty' => 2 ) );

		$this->assertTrue( $this->validate( $product_id, 2, $variation_id ) );
		$this->assertFalse( $this->validate( $product_id, 3, $variation_id ) );
	}

	// Tests: adding to the cart is refused once the cart already holds more than the maximum order total.
	// Breaks: the cart max_total check in add_to_cart_validation.
	// Why: pins today's behaviour: the check reads the cart before this item is added, so the item that crosses the limit is still allowed.
	public function testAddToCartMaximumOrderTotalReadsCartBeforeTheItem(): void {
		update_option( 'wcmmq_max_cart_total', '30' );
		$product = $this->factories->simple_product( array( 'regular_price' => '10' ) );

		$this->add_to_cart( $product->get_id(), 3 );
		$this->assertTrue( $this->validate( $this->factories->simple_product()->get_id(), 5 ) );
		$this->add_to_cart( $this->factories->simple_product( array( 'regular_price' => '10' ) )->get_id(), 1 );
		$this->assertFalse( $this->validate( $this->factories->simple_product()->get_id(), 1 ) );
	}

	// -- Cart check ---------------------------------------------------------

	// Tests: the cart check flags one below the minimum quantity, passes at and above it, and flags one above the maximum.
	// Breaks: the product quantity loop in check_cart_items.
	// Why: a cart under the minimum or over the maximum would reach checkout.
	public function testCartQuantityLimits(): void {
		update_option( 'wcmmq_min_qty', '3' );
		update_option( 'wcmmq_max_qty', '4' );
		$product = $this->factories->simple_product( array( 'name' => 'Widget' ) );

		foreach ( array( 2 => array( 'min ' . $product->get_formatted_name() . ' 3' ), 3 => array(), 4 => array(), 5 => array( 'max ' . $product->get_formatted_name() . ' 4' ) ) as $quantity => $expected ) {
			WC()->cart->empty_cart();
			wc_clear_notices();
			$this->add_to_cart( $product->get_id(), $quantity );
			$this->assertSame( $expected, $this->check_cart(), "quantity $quantity" );
		}
	}

	// Tests: the cart check flags a product total one step below the minimum or above the maximum total.
	// Breaks: the product totals loop in check_cart_items.
	// Why: L08's per-product amounts would not hold in the cart.
	public function testCartProductTotalLimits(): void {
		update_option( 'wcmmq_min_total', '30' );
		update_option( 'wcmmq_max_total', '40' );
		update_option( 'wcmmq_min_total_notice', 'mint {min_total}' );
		update_option( 'wcmmq_max_total_notice', 'maxt {max_total}' );
		$product = $this->factories->simple_product( array( 'regular_price' => '10' ) );

		foreach ( array( 2 => array( 'mint ' . wc_price( 30 ) ), 3 => array(), 4 => array(), 5 => array( 'maxt ' . wc_price( 40 ) ) ) as $quantity => $expected ) {
			WC()->cart->empty_cart();
			wc_clear_notices();
			$this->add_to_cart( $product->get_id(), $quantity );
			$this->assertSame( $expected, $this->check_cart(), "quantity $quantity" );
		}
	}

	// Tests: category quantity totals across products: one below the minimum and one above the maximum are flagged.
	// Breaks: the category quantity loop or wcmmq_pro_get_category_limits().
	// Why: L10's category quantity would not hold.
	public function testCategoryQuantityLimits(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_qty' => 3, 'max_cat_qty' => 4 ) );
		$name     = get_term( $category )->name;
		update_option( 'wcmmq_min_cat_qty_notice', 'mincat {category_name} {min_cat_qty}' );
		update_option( 'wcmmq_max_cat_qty_notice', 'maxcat {category_name} {max_cat_qty}' );
		$first  = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		$second = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );

		foreach ( array( 2 => array( "mincat $name 3" ), 3 => array(), 4 => array(), 5 => array( "maxcat $name 4" ) ) as $quantity => $expected ) {
			WC()->cart->empty_cart();
			wc_clear_notices();
			$this->add_to_cart( $first->get_id(), 1 );
			$this->add_to_cart( $second->get_id(), $quantity - 1 );
			$this->assertSame( $expected, $this->check_cart(), "quantity $quantity" );
		}
	}

	// Tests: category amount totals across products: one step below the minimum and above the maximum are flagged.
	// Breaks: the category totals loop.
	// Why: L10's category amount would not hold.
	public function testCategoryTotalLimits(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_total' => 30, 'max_cat_total' => 40 ) );
		$name     = get_term( $category )->name;
		update_option( 'wcmmq_min_cat_total_notice', 'mincat {category_name} {min_cat_total}' );
		update_option( 'wcmmq_max_cat_total_notice', 'maxcat {category_name} {max_cat_total}' );
		$product = $this->factories->simple_product( array( 'regular_price' => '10', 'category_ids' => array( $category ) ) );

		foreach ( array( 2 => array( "mincat $name " . wc_price( 30 ) ), 3 => array(), 4 => array(), 5 => array( "maxcat $name " . wc_price( 40 ) ) ) as $quantity => $expected ) {
			WC()->cart->empty_cart();
			wc_clear_notices();
			$this->add_to_cart( $product->get_id(), $quantity );
			$this->assertSame( $expected, $this->check_cart(), "quantity $quantity" );
		}
	}

	// Tests: in a store that sells decimals, 0.7 passes a step of 0.1 and 2.6 breaks a maximum of 2.5, named as 2.5.
	// Breaks: check_limit comparing whole numbers or rounding the number in the notice.
	// Why: a store selling by the metre could not use Pro.
	public function testDecimalQuantityLimits(): void {
		remove_filter( 'woocommerce_stock_amount', 'intval' );
		add_filter( 'woocommerce_stock_amount', 'floatval' );
		update_option( 'wcmmq_step', '0.1' );
		update_option( 'wcmmq_max_qty', '2.5' );
		$product = $this->factories->simple_product( array( 'name' => 'Cloth' ) );
		$key     = WC()->cart->add_to_cart( $product->get_id(), 0.7 );
		$this->assertSame( 0.7, WC()->cart->get_cart_item( $key )['quantity'] );
		$this->assertSame( array(), $this->check_cart() );

		WC()->cart->set_quantity( $key, 2.6 );
		$notices = $this->check_cart();
		$this->assertCount( 1, $notices );
		$this->assertStringEndsWith( ' 2.5', $notices[0] );
	}

	// Tests: a category total of 1.10 + 2.20 passes a category maximum of 3.30.
	// Breaks: check_limit comparing the raw sum, which is a hair above 3.30.
	// Why: a shopper exactly at the limit is told to stay at the limit and cannot check out.
	public function testACategoryTotalExactlyAtADecimalMaximumPasses(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'max_cat_total' => '3.30' ) );

		foreach ( array( '1.10', '2.20' ) as $price ) {
			$product = $this->factories->simple_product( array( 'regular_price' => $price, 'category_ids' => array( $category ) ) );
			$this->add_to_cart( $product->get_id(), 1 );
		}

		$this->assertSame( array(), $this->check_cart() );
	}

	// Tests: the number of different products from a category: one below the minimum and one above the maximum are flagged.
	// Breaks: the category products loop.
	// Why: L10's number-of-products limit would not hold.
	public function testCategoryProductCountLimits(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_products' => 2, 'max_cat_products' => 3 ) );
		$name     = get_term( $category )->name;
		$products = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$products[] = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) )->get_id();
		}

		$expected = array(
			1 => array( "You must purchase at least 2 different products from the $name category." ),
			2 => array(),
			3 => array(),
			4 => array( "You can purchase a maximum of 3 different products from the $name category." ),
		);
		foreach ( $expected as $count => $notices ) {
			WC()->cart->empty_cart();
			wc_clear_notices();
			foreach ( array_slice( $products, 0, $count ) as $product_id ) {
				$this->add_to_cart( $product_id, 1 );
			}
			$this->assertSame( $notices, $this->check_cart(), "$count products" );
		}
	}

	// Tests: the storewide "Disable category rule" switch turns every category limit off.
	// Breaks: wcmmq_pro_get_category_limits() not reading wcmmq_ignore_category_limits.
	// Why: L12's storewide switch would do nothing.
	public function testStorewideCategorySwitchTurnsCategoryLimitsOff(): void {
		$category = $this->factories->category( array( 'category_limits' => 'yes', 'min_cat_qty' => 3 ) );
		$product  = $this->factories->simple_product( array( 'category_ids' => array( $category ) ) );
		update_option( 'wcmmq_ignore_category_limits', 'yes' );

		$this->add_to_cart( $product->get_id(), 1 );
		$this->assertSame( array(), $this->check_cart() );
	}

	// Tests: a cart holding only excluded products is not checked.
	// Breaks: the $cart_excluded early return.
	// Why: excluded products (L12) would still be held to order limits.
	public function testCartOfExcludedProductsIsNotChecked(): void {
		update_option( 'wcmmq_min_cart_qty', '5' );
		$product = $this->factories->simple_product();
		update_post_meta( $product->get_id(), '_wcmmq_disable', 'yes' );

		$this->add_to_cart( $product->get_id(), 1 );
		$this->assertSame( array(), $this->check_cart() );
	}

	// Tests: with a coupon, the order total after discount is checked one below, at and one above the minimum.
	// Breaks: check_cart_items summing totals before discount, or apply_cart_limits ignoring the coupon.
	// Why: L13: an order could pass the minimum on its pre-discount total.
	public function testMinimumTotalAfterDiscount(): void {
		update_option( 'wcmmq_min_total_after_discount', '100' );
		update_option( 'wcmmq_min_cart_total_notice', 'mincart {min_cart_total}' );
		$product = $this->factories->simple_product( array( 'regular_price' => '1' ) );

		foreach ( array( 109 => array( 'mincart ' . wc_price( 100 ) ), 110 => array(), 111 => array() ) as $quantity => $expected ) {
			WC()->cart->empty_cart();
			WC()->cart->remove_coupons();
			wc_clear_notices();
			$this->add_to_cart( $product->get_id(), $quantity );
			$this->coupon( 'save10' );
			$this->assertEquals( $quantity - 10, WC()->cart->get_cart_contents_total() );
			$this->assertSame( $expected, $this->check_cart(), "quantity $quantity" );
		}
	}

	// -- Notices ------------------------------------------------------------

	/**
	 * Every notice text the translations tab saves, with a cart that triggers it.
	 *
	 * @return array<string, array{0:string,1:string}>
	 */
	public function notice_cases(): array {
		return array(
			'min qty'           => array( 'wcmmq_min_qty_notice', 'A {product_name} {min_qty}', 'A {name} 3' ),
			'max qty'           => array( 'wcmmq_max_qty_notice', 'A {product_name} {max_qty}', 'A {name} 3' ),
			'min total'         => array( 'wcmmq_min_total_notice', 'A {product_name} {min_total}', 'A {name} {price}' ),
			'max total'         => array( 'wcmmq_max_total_notice', 'A {product_name} {max_total}', 'A {name} {price}' ),
			'step'              => array( 'wcmmq_step_notice', 'A {product_name} {step}', 'A {name} 3' ),
			'min cart qty'      => array( 'wcmmq_min_cart_qty_notice', 'A {min_cart_qty}', 'A 3' ),
			'max cart qty'      => array( 'wcmmq_max_cart_qty_notice', 'A {max_cart_qty}', 'A 3' ),
			'min cart total'    => array( 'wcmmq_min_cart_total_notice', 'A {min_cart_total}', 'A {price}' ),
			'max cart total'    => array( 'wcmmq_max_cart_total_notice', 'A {max_cart_total}', 'A {price}' ),
			'min cat qty'       => array( 'wcmmq_min_cat_qty_notice', 'A {category_name} {min_cat_qty}', 'A {category} 3' ),
			'max cat qty'       => array( 'wcmmq_max_cat_qty_notice', 'A {category_name} {max_cat_qty}', 'A {category} 3' ),
			'min cat total'     => array( 'wcmmq_min_cat_total_notice', 'A {category_name} {min_cat_total}', 'A {category} {price}' ),
			'max cat total'     => array( 'wcmmq_max_cat_total_notice', 'A {category_name} {max_cat_total}', 'A {category} {price}' ),
		);
	}

	/**
	 * The category products notices, whose fields are saved under another name than the cart reads.
	 *
	 * @return array
	 */
	public function products_notice_cases(): array {
		return array(
			'min products' => array( 'wcmmq_min_products_qty_notice', 'A {category_name} {min_products_qty}', 'A {category} 3' ),
			'max products' => array( 'wcmmq_max_products_qty_notice', 'A {category_name} {max_products_qty}', 'A {category} 3' ),
		);
	}

	// Tests: each notice text saved on the translations tab is the text the shopper sees, placeholders filled.
	// Breaks: a notice read under another option name than the field saves, or a placeholder left unreplaced.
	// Why: S07 promises editable notices; a store owner's wording would be silently ignored.
	/**
	 * @dataProvider notice_cases
	 */
	public function testCustomNoticeTextIsShown( string $option, string $template, string $expected ): void {
		$this->assert_notice_shown( $option, $template, $expected );
	}

	// Tests: the category products notice texts saved on the translations tab are the texts the shopper sees.
	// Breaks: the cart reading these notices under another option name than the fields save.
	// Why: S07 promises editable notices; a store owner's wording would be silently ignored.
	/**
	 * @dataProvider products_notice_cases
	 */
	public function testCategoryProductsNoticeTextIsShown( string $option, string $template, string $expected ): void {
		$this->assert_notice_shown( $option, $template, $expected );
	}

	/**
	 * Save a notice text, break its limit, and assert the shopper sees the text with placeholders filled.
	 *
	 * @param string $option   Notice option.
	 * @param string $template Saved text.
	 * @param string $expected Expected text, with {price}, {category} and {name} filled by the test.
	 * @return void
	 */
	protected function assert_notice_shown( string $option, string $template, string $expected ): void {
		update_option( $option, $template );
		$category = $this->factories->category( array( 'category_limits' => 'yes' ) );
		$product  = $this->factories->simple_product( array( 'name' => 'Widget', 'regular_price' => '10', 'category_ids' => array( $category ) ) );
		$id       = $product->get_id();
		$on_add   = false;

		switch ( $option ) {
			case 'wcmmq_min_qty_notice':
				update_option( 'wcmmq_min_qty', '3' );
				$this->add_to_cart( $id, 2 );
				break;
			case 'wcmmq_max_qty_notice':
				update_option( 'wcmmq_max_qty', '3' );
				$on_add = 4;
				break;
			case 'wcmmq_min_total_notice':
				update_option( 'wcmmq_min_total', '30' );
				$this->add_to_cart( $id, 2 );
				break;
			case 'wcmmq_max_total_notice':
				update_option( 'wcmmq_max_total', '30' );
				$on_add = 4;
				break;
			case 'wcmmq_step_notice':
				update_option( 'wcmmq_step', '3' );
				$on_add = 2;
				break;
			case 'wcmmq_min_cart_qty_notice':
				update_option( 'wcmmq_min_cart_qty', '3' );
				$this->add_to_cart( $id, 2 );
				break;
			case 'wcmmq_max_cart_qty_notice':
				update_option( 'wcmmq_max_cart_qty', '3' );
				$this->add_to_cart( $id, 4 );
				break;
			case 'wcmmq_min_cart_total_notice':
				update_option( 'wcmmq_min_cart_total', '30' );
				$this->add_to_cart( $id, 2 );
				break;
			case 'wcmmq_max_cart_total_notice':
				update_option( 'wcmmq_max_cart_total', '30' );
				$this->add_to_cart( $id, 4 );
				break;
			default:
				$keys = array(
					'wcmmq_min_cat_qty_notice'      => array( 'min_cat_qty', 3, 2 ),
					'wcmmq_max_cat_qty_notice'      => array( 'max_cat_qty', 3, 4 ),
					'wcmmq_min_cat_total_notice'    => array( 'min_cat_total', 30, 2 ),
					'wcmmq_max_cat_total_notice'    => array( 'max_cat_total', 30, 4 ),
					'wcmmq_min_products_qty_notice' => array( 'min_cat_products', 3, 1 ),
					'wcmmq_max_products_qty_notice' => array( 'max_cat_products', 3, 1 ),
				);
				list( $key, $limit, $quantity ) = $keys[ $option ];
				update_term_meta( $category, '_wcmmq_' . $key, $limit );
				$this->add_to_cart( $id, $quantity );
				if ( 'max_cat_products' === $key ) {
					for ( $i = 0; $i < 3; $i++ ) {
						$this->add_to_cart( $this->factories->simple_product( array( 'category_ids' => array( $category ) ) )->get_id(), 1 );
					}
				}
		}

		if ( $on_add ) {
			$this->assertFalse( $this->validate( $id, $on_add ) );
			$notices = $this->notices();
		} else {
			$notices = $this->check_cart();
		}

		$price = false !== strpos( $option, 'cat_total' ) || false !== strpos( $option, '_total_notice' ) ? wc_price( 30 ) : '';
		$expected = array( str_replace( array( '{price}', '{category}', '{name}' ), array( $price, get_term( $category )->name, $product->get_formatted_name() ), $expected ) );
		$this->assertSame( $expected, $notices );
	}

	// Tests: with the quantity notices never saved, the cart check still shows the default text the settings screen offers.
	// Breaks: get_option( 'wcmmq_min_qty_notice' ) without a default in check_cart_items.
	// Why: a store that never opened the translations tab would show an empty error and block checkout with no reason given.
	public function testUnsavedQuantityNoticesFallBackToTheirDefault(): void {
		delete_option( 'wcmmq_min_qty_notice' );
		update_option( 'wcmmq_min_qty', '3' );
		$product = $this->factories->simple_product( array( 'name' => 'Widget' ) );
		$this->add_to_cart( $product->get_id(), 2 );

		$this->assertSame( array( 'The minimum allowed quantity for ' . $product->get_formatted_name() . ' is 3.' ), $this->check_cart() );
	}

	// Tests: Pro still finds its limits when an earlier filter answers false.
	// Breaks: set_product_limits or apply_cart_limits merging into something that is not an array.
	// Why: a store with such a snippet would get a fatal error on every shop, product and cart page.
	public function testAnEarlierFilterThatAnswersFalseIsNotFatal(): void {
		add_filter( 'wc_min_max_quantities_product_limits', '__return_false' );
		add_filter( 'wc_min_max_quantities_cart_limits', '__return_false' );
		$product = $this->factories->simple_product();
		$this->factories->role_limits( 'customer', array( 'min_qty' => '12', 'min_cart_qty' => '4' ) );
		$this->factories->sign_in( 'customer' );

		$this->assertEquals( 12, $this->limits( $product->get_id() )['min_qty'] );
		$this->assertSame( 4, wcmmq_get_cart_limits()['min_qty'] );
	}

	/**
	 * Apply a fixed cart coupon worth 10.
	 *
	 * @param string $code Coupon code.
	 * @return void
	 */
	protected function coupon( string $code ): void {
		if ( ! wc_get_coupon_id_by_code( $code ) ) {
			$coupon = new \WC_Coupon();
			$coupon->set_props( array( 'code' => $code, 'discount_type' => 'fixed_cart', 'amount' => 10 ) );
			$coupon->save();
		}
		$this->assertTrue( WC()->cart->apply_coupon( $code ) );
		WC()->cart->calculate_totals();
	}
}

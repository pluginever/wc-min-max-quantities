<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests;

/**
 * Tests for the storefront cart rules.
 */
class CartTest extends TestCase {

	/**
	 * Run the add-to-cart validation filter as WooCommerce does.
	 *
	 * @param int $product_id   Product ID.
	 * @param int $quantity     Quantity being added.
	 * @param int $variation_id Variation ID.
	 * @return bool
	 */
	private function validate( int $product_id, int $quantity, int $variation_id = 0 ): bool {
		$this->cart();
		return (bool) apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id );
	}

	/**
	 * Put a product in the cart at an exact quantity, bypassing the add-to-cart rounding.
	 *
	 * @param int $product_id Product ID.
	 * @param int $quantity   Quantity.
	 * @return void
	 */
	private function put( int $product_id, int $quantity ): void {
		$key = $this->cart()->add_to_cart( $product_id, 1 );
		$this->cart()->set_quantity( $key, $quantity, false );
	}

	/**
	 * Run the cart check WooCommerce runs on the cart and checkout pages.
	 *
	 * @return array<int, string>
	 */
	private function check(): array {
		wc_clear_notices();
		do_action( 'woocommerce_check_cart_items' );

		return array_values( array_filter( $this->error_notices(), static fn( $n ) => false !== strpos( $n, 'quantity' ) || false !== strpos( $n, 'total' ) || false !== strpos( $n, 'groups' ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Quantity input
	|--------------------------------------------------------------------------
	*/

	/**
	 * The quantity input arguments for a product.
	 *
	 * @param \WC_Product $product Product.
	 * @return array<string, mixed>
	 */
	private function input( \WC_Product $product ): array {
		return apply_filters( 'woocommerce_quantity_input_args', array( 'min_value' => 0, 'max_value' => -1, 'step' => 1, 'input_value' => 1 ), $product );
	}

	// Tests: woocommerce_quantity_input_args gets the minimum, maximum and step.
	// Breaks: set_quantity_args unhooked or a key renamed.
	// Why: the quantity box is the first place the shopper sees the limit.
	public function testTheQuantityInputCarriesMinimumMaximumAndStep(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 4, 'max_qty' => 12, 'step' => 2 ) );

		$args = $this->input( wc_get_product( $product->get_id() ) );

		$this->assertSame( array( 4, 12, 2 ), array( $args['min_value'], $args['max_value'], $args['step'] ) );
	}

	// Tests: limits off the step are moved to the nearest multiples inside them, and the box moves by the step.
	// Breaks: sending the limits as saved, or a step of 1.
	// Why: WooCommerce moves them the same way for the block cart, and the box must not offer a quantity the cart refuses.
	public function testLimitsOffTheStepMoveToTheNearestMultiples(): void {
		$product = $this->factories->simple_product();

		foreach ( array( array( 0, 10, 3, 9 ), array( 5, 10, 6, 9 ), array( 2, 2, 3, 3 ) ) as list( $min, $max, $first, $last ) ) {
			$this->set_global_limits( array( 'min_qty' => $min, 'max_qty' => $max, 'step' => 3 ) );
			$args = $this->input( wc_get_product( $product->get_id() ) );
			$this->assertSame( array( $first, $last, 3 ), array( $args['min_value'], $args['max_value'], $args['step'] ) );
		}
	}

	// Tests: a minimum above the stock of a product that cannot backorder is lowered to the stock.
	// Breaks: the stock check removed.
	// Why: otherwise the box would start above what can be bought.
	public function testTheMinimumIsLoweredToTheStockWithoutBackorders(): void {
		$product = $this->factories->simple_product( array( 'manage_stock' => true, 'stock_quantity' => 2 ) );
		$this->set_global_limits( array( 'min_qty' => 3, 'max_qty' => 5 ) );

		$args = $this->input( wc_get_product( $product->get_id() ) );

		$this->assertSame( array( 2, 2 ), array( (int) $args['min_value'], (int) $args['max_value'] ) );
	}

	// Tests: an excluded product keeps the input WooCommerce built.
	// Breaks: the exclusion check removed.
	// Why: the readme promises excluded products ignore the rules.
	public function testAnExcludedProductKeepsTheDefaultInput(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 4, 'step' => 2 ) );
		$this->assertSame( 4, $this->input( wc_get_product( $product->get_id() ) )['min_value'] );

		update_post_meta( $product->get_id(), '_wcmmq_disable', 'yes' );
		wp_cache_flush();
		$this->assertSame( 0, $this->input( wc_get_product( $product->get_id() ) )['min_value'] );
	}

	// Tests: a product on a grouped product's page keeps 0 as its minimum and moves by the step.
	// Breaks: the check for the input name of a grouped product.
	// Why: a shopper who wants one product of the group must be able to leave the others at 0.
	public function testAGroupedProductRowDoesNotGetTheStepAsMinimum(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 2 ) );

		$args = apply_filters(
			'woocommerce_quantity_input_args',
			array( 'input_name' => "quantity[{$product->get_id()}]", 'min_value' => 0, 'max_value' => -1, 'step' => 1 ),
			wc_get_product( $product->get_id() )
		);

		$this->assertSame( array( 0, 2 ), array( $args['min_value'], $args['step'] ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Shop loop
	|--------------------------------------------------------------------------
	*/

	// Tests: the loop button carries the minimum rounded up to the step, in data-quantity and in the link when ajax is off.
	// Breaks: add_to_cart_link unhooked or the rounding changed.
	// Why: a shop-page click must add a quantity that passes the rules.
	public function testTheLoopButtonCarriesTheFirstValidQuantity(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 3, 'step' => 2 ) );
		update_option( 'woocommerce_enable_ajax_add_to_cart', 'no' );

		$html = apply_filters( 'woocommerce_loop_add_to_cart_link', '<a href="https://example.org/?add-to-cart=1" class="button">Add</a>', wc_get_product( $product->get_id() ) );

		$this->assertStringContainsString( 'data-quantity="4"', $html );
		$this->assertStringContainsString( 'quantity=4', $html );
	}

	// Tests: the loop button of a variable or excluded product is left alone.
	// Breaks: the type or exclusion check removed.
	// Why: a variable product opens its page; an excluded one has no rule.
	public function testTheLoopButtonOfVariableAndExcludedProductsIsUnchanged(): void {
		$variable = $this->factories->variable_product( 1 );
		$excluded = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 3 ) );
		$html = '<a href="https://example.org/" class="button">Add</a>';
		$this->assertStringContainsString( 'data-quantity="3"', apply_filters( 'woocommerce_loop_add_to_cart_link', $html, wc_get_product( $excluded->get_id() ) ) );

		update_post_meta( $excluded->get_id(), '_wcmmq_disable', 'yes' );
		wp_cache_flush();

		$this->assertSame( $html, apply_filters( 'woocommerce_loop_add_to_cart_link', $html, $variable ) );
		$this->assertSame( $html, apply_filters( 'woocommerce_loop_add_to_cart_link', $html, wc_get_product( $excluded->get_id() ) ) );
	}

	// Tests: adding below the minimum adds the minimum, an off-step quantity is rounded up, and a valid one is kept.
	// Breaks: set_loop_add_to_cart_quantity unhooked from woocommerce_add_to_cart_quantity.
	// Why: one click on the shop page must give a cart that passes.
	public function testAddingToCartRoundsTheQuantityUpToTheRules(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 3, 'step' => 1 ) );
		$this->assertSame( 3, apply_filters( 'woocommerce_add_to_cart_quantity', 1, $product->get_id(), 0 ) );
		$key = $this->cart()->add_to_cart( $product->get_id(), 1 );
		$this->assertSame( 3, $this->cart()->get_cart_item( $key )['quantity'] );

		$this->cart()->empty_cart();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 4 ) );
		$key = $this->cart()->add_to_cart( $product->get_id(), 5 );
		$this->assertSame( 8, $this->cart()->get_cart_item( $key )['quantity'] );

		$this->cart()->empty_cart();
		$key = $this->cart()->add_to_cart( $product->get_id(), 12 );
		$this->assertSame( 12, $this->cart()->get_cart_item( $key )['quantity'] );
	}

	// Tests: an add of a real product with a non-numeric quantity is refused with the minimum notice, under unsaved settings.
	// Breaks: validation building its notice from no product.
	// Why: any visitor could post quantity=abc for any product and get a fatal error page.
	public function testAnAddWithABadQuantityIsRefusedWithoutAFatal(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		array_map( 'delete_option', array( 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_step' ) );

		$this->assertFalse( $this->validate( $product->get_id(), wc_stock_amount( 'abc' ) ) );
		$this->assertSame( array( sprintf( 'The minimum required quantity for Mug (#%d) is 1.', $product->get_id() ) ), $this->error_notices() );
	}

	/*
	|--------------------------------------------------------------------------
	| Add to cart validation
	|--------------------------------------------------------------------------
	*/

	// Tests: the minimum refuses one below and allows at and one above, with the minimum notice.
	// Breaks: the comparison or the notice text changed.
	// Why: the core promise of the plugin.
	public function testTheMinimumIsEnforcedAtAddToCart(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		$this->set_global_limits( array( 'min_qty' => 3, 'step' => 0 ) );

		$this->assertFalse( $this->validate( $product->get_id(), 2 ) );
		$this->assertSame( array( sprintf( 'The minimum required quantity for Mug (#%d) is 3.', $product->get_id() ) ), $this->error_notices() );
		$this->assertTrue( $this->validate( $product->get_id(), 3 ) );
		$this->assertTrue( $this->validate( $product->get_id(), 4 ) );
	}

	// Tests: the maximum allows one below and at and refuses one above, counting what is already in the cart.
	// Breaks: the cart quantity no longer added in.
	// Why: two adds of 3 must not get past a maximum of 5.
	public function testTheMaximumIsEnforcedAtAddToCartIncludingTheCart(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		$this->set_global_limits( array( 'min_qty' => 0, 'max_qty' => 5, 'step' => 0 ) );

		$this->assertTrue( $this->validate( $product->get_id(), 4 ) );
		$this->assertTrue( $this->validate( $product->get_id(), 5 ) );
		$this->assertFalse( $this->validate( $product->get_id(), 6 ) );
		$this->assertSame( array( sprintf( 'The maximum allowed quantity for Mug (#%d) is 5.', $product->get_id() ) ), $this->error_notices() );

		$this->put( $product->get_id(), 3 );
		$this->assertFalse( $this->validate( $product->get_id(), 3 ) );
	}

	// Tests: the step refuses one below and one above a multiple and allows the multiple.
	// Breaks: the modulo check changed.
	// Why: a store selling in packs of 3 must not get 4.
	public function testTheStepIsEnforcedAtAddToCart(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 3 ) );

		$this->assertFalse( $this->validate( $product->get_id(), 2 ) );
		$this->assertSame( array( sprintf( 'The quantity of Mug (#%d) must be purchased in groups of 3.', $product->get_id() ) ), $this->error_notices() );
		$this->assertTrue( $this->validate( $product->get_id(), 3 ) );
		$this->assertFalse( $this->validate( $product->get_id(), 4 ) );
	}

	// Tests: variations of one product are summed toward the parent's maximum.
	// Breaks: counting only the variation being added.
	// Why: free limits are per product; three of each of two sizes is six of the product.
	public function testVariationsAreSummedTowardTheParentMaximum(): void {
		$product = $this->factories->variable_product( 2 );
		list( $first, $second ) = $product->get_children();
		$this->set_global_limits( array( 'min_qty' => 0, 'max_qty' => 5, 'step' => 0 ) );
		$this->cart()->add_to_cart( $product->get_id(), 3, $first );

		$this->assertTrue( $this->validate( $product->get_id(), 2, $second ) );
		$this->assertFalse( $this->validate( $product->get_id(), 3, $second ) );
	}

	// Tests: an excluded product passes whatever the quantity.
	// Breaks: the exclusion check removed.
	// Why: the readme promises it ignores the rules.
	public function testAnExcludedProductPassesAnyQuantity(): void {
		$product = $this->factories->simple_product();
		update_post_meta( $product->get_id(), '_wcmmq_disable', 'yes' );
		$this->set_global_limits( array( 'min_qty' => 3, 'max_qty' => 5 ) );

		$this->assertTrue( $this->validate( $product->get_id(), 1 ) );
		$this->assertTrue( $this->validate( $product->get_id(), 50 ) );
	}

	/**
	 * Saved limits and a quantity that breaks one of them.
	 *
	 * @return array<string, array{0: array<string, int>|null, 1: int}>
	 */
	public function brokenLimits(): array {
		return array(
			'unsaved settings, zero'     => array( null, 0 ),
			'unsaved settings, negative' => array( null, -1 ),
			'below the minimum'          => array( array( 'min_qty' => 2, 'max_qty' => 0, 'step' => 0 ), 1 ),
			'above the maximum'          => array( array( 'min_qty' => 0, 'max_qty' => 5, 'step' => 0 ), 6 ),
			'off the step'               => array( array( 'min_qty' => 0, 'max_qty' => 0, 'step' => 2 ), 3 ),
		);
	}

	// Tests: an id that is not a product passes validation without a notice, whichever limit the quantity breaks.
	// Breaks: add_to_cart_validation building a notice from get_formatted_name() before checking the product exists.
	// Why: any visitor could post such an id to the ajax add to cart and get a fatal error page.
	/**
	 * @dataProvider brokenLimits
	 *
	 * @param array<string, int>|null $limits   Saved limits; null for settings never saved.
	 * @param int                     $quantity Quantity.
	 */
	public function testAnIdThatIsNotAProductPassesValidationWithoutAFatal( ?array $limits, int $quantity ): void {
		array_map( 'delete_option', array( 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_step' ) );
		$this->set_global_limits( (array) $limits );

		$this->assertTrue( $this->validate( self::factory()->post->create(), $quantity ) );
		$this->assertTrue( $this->validate( PHP_INT_MAX, $quantity ) );
		$this->assertSame( array(), $this->error_notices() );
	}

	// Tests: the order minimum does not refuse an add to cart; it is only checked on the cart page.
	// Breaks: an order-minimum check added at add to cart (the shopper could never build up to it).
	// Why: pinned as shipped; one item below the order minimum must still go in the cart.
	public function testTheOrderMinimumIsNotCheckedAtAddToCart(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_qty' => 5 ) );

		$this->assertTrue( $this->validate( $product->get_id(), 4 ) );
		$this->assertSame( array(), $this->error_notices() );
	}

	// Tests: the order maximum refuses an add once the cart already holds more.
	// Breaks: the cart-level check removed.
	// Why: the order maximum is a free feature.
	public function testTheOrderMaximumIsCheckedAtAddToCart(): void {
		$a = $this->factories->simple_product();
		$b = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'max_cart_qty' => 5 ) );
		$this->put( $a->get_id(), 6 );

		$this->assertFalse( $this->validate( $b->get_id(), 1 ) );
		$this->assertContains( 'The maximum allowed order quantity is 5.', $this->error_notices() );
	}

	// Tests: the order maximum total refuses an add once the cart is above it.
	// Breaks: comparing formatted price strings.
	// Why: the maximum order amount is a free feature.
	public function testTheOrderMaximumTotalIsCheckedAtAddToCart(): void {
		$a = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'max_cart_total' => 50 ) );
		$this->put( $a->get_id(), 6 );
		$this->cart()->calculate_totals();
		$this->assertFalse( $this->validate( $a->get_id(), 1 ) );
	}

	// Tests: the cart check and the add-to-cart validation do nothing when WooCommerce has not loaded the cart, and the old functions answer 0.
	// Breaks: reading WC()->cart without checking it.
	// Why: a floating cart or a REST request would stop the page with a fatal error.
	public function testARequestWithoutACartIsLeftAlone(): void {
		$product_id = $this->factories->simple_product()->get_id();
		$cart       = WC()->cart;
		WC()->cart  = null;

		try {
			do_action( 'woocommerce_check_cart_items' );
			$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1 ) );
			$this->assertSame( array( 0, 0 ), array( wcmmq_get_cart_quantity( $product_id ), wcmmq_get_cart_total( $product_id ) ) );
		} finally {
			WC()->cart = $cart;
		}
	}

	// Tests: the maximum order total reads the prices a discount plugin sets while WooCommerce calculates the totals.
	// Breaks: reading the cart prices before the totals were calculated.
	// Why: a cart of 6 discounted to 5 each is worth 30, and the shopper would be refused at 50.
	public function testTheOrderMaximumTotalReadsDiscountedPrices(): void {
		global $wp_actions;
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'max_cart_total' => 50 ) );
		$this->put( $product->get_id(), 6 );
		add_action( 'woocommerce_before_calculate_totals', static fn( $cart ) => array_map( static fn( $item ) => $item['data']->set_price( 5 ), $cart->get_cart() ) );
		unset( $wp_actions['woocommerce_before_calculate_totals'] );

		$this->assertTrue( $this->validate( $product->get_id(), 1 ) );
	}

	// Tests: at add to cart a cart worth exactly the decimal maximum passes, and a product without a price does not stop it.
	// Breaks: the total compared without rounding, or the price multiplied as an empty text.
	// Why: 0.1 + 0.2 sums to just above 0.3 in PHP, and PHP 8 throws on an empty price.
	public function testTheOrderMaximumTotalAtAddToCartSurvivesFloatsAndEmptyPrices(): void {
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'max_cart_total' => '0.3' ) );
		foreach ( array( '0.1', '0.2', '5' ) as $price ) {
			$product = $this->factories->simple_product( array( 'regular_price' => $price ) );
			$this->put( $product->get_id(), 1 );
		}
		$this->cart()->calculate_totals();
		foreach ( $this->cart()->cart_contents as $item ) {
			'5' === $item['data']->get_price() && $item['data']->set_price( '' );
		}

		$this->assertTrue( $this->validate( $product->get_id(), 1 ) );
	}

	// Tests: wc_min_max_quantities_add_to_cart_validation decides last when every rule passed.
	// Breaks: the filter removed.
	// Why: the Pro add-on adds its own checks here.
	public function testTheValidationFilterDecidesLast(): void {
		$product = $this->factories->simple_product();
		add_filter( 'wc_min_max_quantities_add_to_cart_validation', '__return_false' );

		$this->assertFalse( $this->validate( $product->get_id(), 1 ) );
	}

	// Tests: the Store API refuses an add-item below the minimum.
	// Breaks: the validation not reaching block carts.
	// Why: block checkout is the default in new stores.
	public function testTheStoreApiRefusesAnAddBelowTheMinimum(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug', 'sku' => 'MUG' ) );
		$this->set_global_limits( array( 'min_qty' => 3, 'step' => 0 ) );
		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		$this->cart();

		$request = new \WP_REST_Request( 'POST', '/wc/store/v1/cart/add-item' );
		$request->set_param( 'id', $product->get_id() );
		$request->set_param( 'quantity', 2 );

		$response = rest_do_request( $request );
		$this->assertSame( array( 400, 'woocommerce_rest_add_to_cart_error', 'The minimum required quantity for Mug (MUG) is 3.' ), array( $response->get_status(), $response->get_data()['code'], wp_strip_all_tags( $response->get_data()['message'] ) ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Cart check
	|--------------------------------------------------------------------------
	*/

	// Tests: on the cart page each product limit flags one below or above and passes at the limit, and hides the checkout button.
	// Breaks: check_cart_items unhooked or the comparisons changed.
	// Why: quantities changed on the cart page are only caught here.
	public function testTheCartCheckEnforcesProductLimits(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		$this->set_global_limits( array( 'min_qty' => 3, 'max_qty' => 6, 'step' => 0 ) );
		$this->assertSame( 20, has_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout' ) );

		foreach ( array( 2 => 1, 3 => 0, 4 => 0, 5 => 0, 6 => 0, 7 => 1 ) as $quantity => $errors ) {
			$this->cart()->empty_cart();
			$this->put( $product->get_id(), $quantity );
			$this->assertCount( $errors, $this->check(), "quantity {$quantity}" );
		}
		$this->assertFalse( has_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout' ) );
	}

	// Tests: the step flags quantities that are not a multiple at the cart.
	// Breaks: the step check removed.
	// Why: packs of 3 must stay packs of 3 after a cart edit.
	public function testTheCartCheckEnforcesTheStep(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 3 ) );

		foreach ( array( 2 => 1, 3 => 0, 4 => 1 ) as $quantity => $errors ) {
			$this->cart()->empty_cart();
			$this->put( $product->get_id(), $quantity );
			$this->assertCount( $errors, $this->check(), "quantity {$quantity}" );
		}
	}

	// Tests: the order minimum and maximum quantity flag one below and one above and pass at the limit.
	// Breaks: the order quantity sum or the comparisons.
	// Why: order quantity limits are free features.
	public function testTheCartCheckEnforcesOrderQuantity(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_qty' => 3, 'max_cart_qty' => 5 ) );

		foreach ( array( 2 => 1, 3 => 0, 4 => 0, 5 => 0, 6 => 1 ) as $quantity => $errors ) {
			$this->cart()->empty_cart();
			$this->put( $product->get_id(), $quantity );
			$this->assertCount( $errors, $this->check(), "quantity {$quantity}" );
		}
	}

	// Tests: the order minimum and maximum total flag one unit below and above and pass at the limit.
	// Breaks: the line amount sum or the comparisons.
	// Why: order amount limits are free features.
	public function testTheCartCheckEnforcesOrderTotal(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_total' => 30, 'max_cart_total' => 50 ) );

		foreach ( array( 2 => 1, 3 => 0, 4 => 0, 5 => 0, 6 => 1 ) as $quantity => $errors ) {
			$this->cart()->empty_cart();
			$this->put( $product->get_id(), $quantity );
			$this->assertCount( $errors, $this->check(), "quantity {$quantity}" );
		}
	}

	// Tests: a 49.99 minimum order amount refuses a 49.50 cart.
	// Breaks: the int cast on the order amounts.
	// Why: the settings field accepts decimals.
	public function testTheCartCheckKeepsDecimalOrderAmounts(): void {
		$product = $this->factories->simple_product( array( 'regular_price' => '9.90' ) );
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_total' => '49.99' ) );
		$this->put( $product->get_id(), 5 );
		$this->assertCount( 1, $this->check() );
	}

	// Tests: a cart worth exactly the decimal minimum passes, whatever the float sum.
	// Breaks: the order total compared without rounding.
	// Why: 4.99 + 19.99 + 24.95 sums to just under 49.93 in PHP.
	public function testTheCartCheckPassesACartExactlyAtADecimalMinimum(): void {
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_total' => '49.93' ) );
		foreach ( array( '4.99', '19.99', '24.95' ) as $price ) {
			$this->put( $this->factories->simple_product( array( 'regular_price' => $price ) )->get_id(), 1 );
		}
		$this->assertCount( 0, $this->check() );
	}

	// Tests: the order amounts follow the store's price decimals and a filter's text value.
	// Breaks: the rounding or the cast in get_cart_limits.
	// Why: a store without decimals shows 50 for 49.99, and must not refuse a cart of 50.
	public function testTheOrderAmountsAreRoundedToThePriceDecimals(): void {
		update_option( 'woocommerce_price_num_decimals', 0 );
		$this->set_global_limits( array( 'max_cart_total' => '49.99' ) );
		$this->assertSame( 50.0, $this->plugin->limits->get_cart_limits()['max_total'] );

		add_filter( 'wc_min_max_quantities_cart_limits', static fn( $limits ) => array_merge( $limits, array( 'min_total' => '49,99' ) ) );
		$this->assertSame( 49.0, $this->plugin->limits->get_cart_limits()['min_total'] );
	}

	// Tests: a product without a price does not stop the cart check.
	// Breaks: the price multiplied as an empty text.
	// Why: PHP 8 throws on it, and the shopper gets an error page for the cart.
	public function testTheCartCheckSurvivesAProductWithoutAPrice(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0 ) );
		$this->put( $product->get_id(), 1 );
		foreach ( $this->cart()->cart_contents as $key => $item ) {
			$this->cart()->cart_contents[ $key ]['data']->set_price( '' );
		}
		$this->assertCount( 0, $this->check() );
	}

	// Tests: an excluded product is not checked itself but still counts toward the order quantity; an all-excluded cart is not checked.
	// Breaks: either behaviour changed.
	// Why: pinned as today's enforcement.
	public function testExcludedProductsCountTowardOrderLimitsUnlessTheCartIsAllExcluded(): void {
		$excluded = $this->factories->simple_product();
		$normal   = $this->factories->simple_product();
		update_post_meta( $excluded->get_id(), '_wcmmq_disable', 'yes' );
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'max_cart_qty' => 5 ) );

		$this->put( $excluded->get_id(), 6 );
		$this->assertCount( 0, $this->check() );

		$this->put( $normal->get_id(), 1 );
		$this->assertCount( 1, $this->check() );
	}

	/*
	|--------------------------------------------------------------------------
	| Decimal quantities
	|--------------------------------------------------------------------------
	*/

	// Tests: a store that sells whole quantities reads a saved 2.5 as 2, a store that sells decimals reads 2.5.
	// Breaks: casting the limits instead of asking WooCommerce.
	// Why: a store selling cloth by the metre would get a minimum of 2 where its owner typed 2.5.
	public function testTheLimitsFollowTheStoresQuantitySetting(): void {
		$product = $this->factories->simple_product();
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => '2.5', 'max_qty' => '7.5', 'step' => '0.5' ) );
		$limits = wcmmq_get_product_limits( $product->get_id() );
		$this->assertSame( array( 2, 7, 0 ), array( $limits['min_qty'], $limits['max_qty'], $limits['step'] ) );

		$this->sell_decimal_quantities();
		$limits = wcmmq_get_product_limits( $product->get_id() );
		$this->assertSame( array( 2.5, 7.5, 0.5 ), array( $limits['min_qty'], $limits['max_qty'], $limits['step'] ) );
	}

	// Tests: with a minimum 0.5, maximum 2.5 and step 0.1, each quantity passes or fails at add to cart, and the notice names the decimal.
	// Breaks: a cast, a % or a rounded number in the notice.
	// Why: 0.3 / 0.1 is not a whole number in PHP, so a valid quantity would be refused.
	public function testDecimalLimitsAreEnforcedAtAddToCart(): void {
		$this->sell_decimal_quantities();
		$product = $this->factories->simple_product();
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => '0.5', 'max_qty' => '2.5', 'step' => '0.1' ) );

		foreach ( array( '0.4' => false, '0.5' => true, '0.7' => true, '0.75' => false, '2.5' => true, '2.6' => false ) as $quantity => $passes ) {
			$this->assertSame( $passes, apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), (float) $quantity ), "quantity $quantity" );
		}

		$notices = implode( ' ', wp_list_pluck( wc_get_notices( 'error' ), 'notice' ) );
		foreach ( array( 'is 0.5.', 'is 2.5.', 'groups of 0.1.' ) as $text ) {
			$this->assertStringContainsString( $text, $notices );
		}
	}

	// Tests: with a step of 1 an add of 1.5 is refused, and with a step of 0.5 it passes.
	// Breaks: casting the quantity to a whole number before the step check.
	// Why: WooCommerce sells only multiples of the step, so the block cart would refuse what the product page took.
	public function testADecimalQuantityMustBeAMultipleOfTheStep(): void {
		$this->sell_decimal_quantities();
		$product = $this->factories->simple_product();

		foreach ( array( '1' => false, '0.5' => true ) as $step => $passes ) {
			$this->set_product_limits( $product->get_id(), array( 'min_qty' => '1', 'step' => $step ) );
			$this->assertSame( $passes, apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 1.5 ), "step $step" );
		}
	}

	// Tests: two lines of 0.1 and 0.2 pass an order maximum of 0.3, and a third line breaks it.
	// Breaks: comparing the raw sum, which is a hair above 0.3.
	// Why: a shopper exactly at the limit could not check out.
	public function testACartExactlyAtADecimalOrderMaximumPasses(): void {
		$this->sell_decimal_quantities();
		$this->set_global_limits( array( 'max_cart_qty' => '0.3' ) );
		WC()->cart->add_to_cart( $this->factories->simple_product()->get_id(), 0.1 );
		WC()->cart->add_to_cart( $this->factories->simple_product()->get_id(), 0.2 );
		do_action( 'woocommerce_check_cart_items' );
		$this->assertSame( 0, wc_notice_count( 'error' ) );

		WC()->cart->add_to_cart( $this->factories->simple_product()->get_id(), 0.1 );
		do_action( 'woocommerce_check_cart_items' );
		$this->assertStringContainsString( '0.3', wc_get_notices( 'error' )[0]['notice'] );
	}

	// Tests: 0.1 in the cart and 0.2 more pass a product maximum of 0.3, at add to cart and on the cart page.
	// Breaks: comparing the raw sum, which is a hair above 0.3.
	// Why: a shopper exactly at the limit could not buy.
	public function testAProductExactlyAtADecimalMaximumPasses(): void {
		$this->sell_decimal_quantities();
		$product = $this->factories->variable_product( 2 );
		list( $first, $second ) = $product->get_children();
		$this->set_global_limits( array( 'max_qty' => '0.3', 'step' => '0.1' ) );
		$this->cart()->add_to_cart( $product->get_id(), 0.1, $first );

		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 0.2, $second ) );
		$this->cart()->add_to_cart( $product->get_id(), 0.2, $second );
		$this->assertCount( 0, $this->check() );
	}

	// Tests: a filter that answers empty strings for the limits means no limit, on the product page and at add to cart.
	// Breaks: dividing by the filtered value as it comes.
	// Why: PHP 8 stops the product page with a fatal error.
	public function testEmptyLimitsFromAFilterAreNoLimit(): void {
		add_filter( 'wc_min_max_quantities_product_limits', static fn() => array( 'min_qty' => '', 'max_qty' => '', 'step' => '3', 'rule' => 'custom' ) );
		$product = $this->factories->simple_product();

		$args = apply_filters( 'woocommerce_quantity_input_args', array( 'input_name' => 'quantity', 'min_value' => 0, 'max_value' => -1, 'step' => 1 ), wc_get_product( $product->get_id() ) );
		$this->assertSame( array( 3, -1, 3 ), array( $args['min_value'], $args['max_value'], $args['step'] ) );
		$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), 3 ) );
	}

	// Tests: the quantity input, the shop button and an add below the minimum all carry the decimal limits.
	// Breaks: absint on the way to the product page or the shop.
	// Why: the shopper would be offered a quantity the cart refuses.
	public function testTheProductPageAndShopCarryDecimalLimits(): void {
		$this->sell_decimal_quantities();
		$product = $this->factories->simple_product();
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => '0.6', 'max_qty' => '3', 'step' => '0.25' ) );
		$this->assertSame( 0.75, apply_filters( 'woocommerce_add_to_cart_quantity', 0.1, $product->get_id() ) );

		$this->set_product_limits( $product->get_id(), array( 'min_qty' => '0.5' ) );
		$args = apply_filters( 'woocommerce_quantity_input_args', array( 'input_name' => 'quantity', 'min_value' => 0, 'max_value' => -1, 'step' => 1 ), wc_get_product( $product->get_id() ) );
		$this->assertSame( array( 0.5, 3.0, 0.25 ), array( $args['min_value'], $args['max_value'], $args['step'] ) );
		$this->assertStringContainsString( 'data-quantity="0.5"', apply_filters( 'woocommerce_loop_add_to_cart_link', '<a href="?add-to-cart=1">Add</a>', wc_get_product( $product->get_id() ) ) );
	}

	// Tests: with limits off the step, the quantity box starts at a buyable quantity and every quantity it offers passes at add to cart.
	// Breaks: sending the minimum as saved, a step of 1, or an opening value between two steps.
	// Why: the browser and the cart would each refuse what the other allows, so nobody could buy the product.
	public function testADecimalMinimumOffTheStepLeavesABuyableQuantity(): void {
		$this->sell_decimal_quantities();

		foreach ( array( array( '0.5', '0', '1' ), array( '0.6', '3', '0.25' ), array( '0.6', '0', '0.3' ), array( '0.5', '2.9', '0.3' ) ) as list( $min, $max, $step ) ) {
			$product = $this->factories->simple_product();
			$this->set_product_limits( $product->get_id(), array( 'min_qty' => $min, 'max_qty' => $max, 'step' => $step ) );
			$args = apply_filters( 'woocommerce_quantity_input_args', array( 'input_name' => 'quantity', 'input_value' => 1, 'min_value' => 1, 'max_value' => -1, 'step' => 1 ), wc_get_product( $product->get_id() ) );

			$opening = max( $args['input_value'], $args['min_value'] );
			foreach ( array( $opening, $args['min_value'], $args['min_value'] + $args['step'] ) as $quantity ) {
				$this->assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $product->get_id(), $quantity ), "minimum $min, step $step, quantity $quantity" );
			}
		}
	}

	// Tests: on the cart page a line keeps the quantity the shopper holds, though it is off the step.
	// Breaks: the opening value corrected outside the product page.
	// Why: the cart would show a quantity the shopper does not have.
	public function testACartLineOffTheStepKeepsItsQuantity(): void {
		$this->sell_decimal_quantities();
		$product = $this->factories->simple_product();
		$this->set_product_limits( $product->get_id(), array( 'min_qty' => '0.6', 'step' => '0.3' ) );

		$args = apply_filters( 'woocommerce_quantity_input_args', array( 'input_name' => 'cart[abc][qty]', 'input_value' => 1, 'min_value' => 0, 'max_value' => -1, 'step' => 1 ), wc_get_product( $product->get_id() ) );
		$this->assertSame( 1, $args['input_value'] );
	}

	// Tests: a variation with a decimal minimum off the step starts at the first buyable quantity and moves by the step.
	// Breaks: the variation data carrying the minimum as saved, or a step of 1.
	// Why: choosing the variation would put a refused quantity in the box.
	public function testAVariationMinimumOffTheStepStartsAtABuyableQuantity(): void {
		$this->sell_decimal_quantities();
		$product   = $this->factories->variable_product( 1 );
		$variation = wc_get_product( $product->get_children()[0] );
		$this->set_global_limits( array( 'min_qty' => '0.6', 'max_qty' => '2.9', 'step' => '0.25' ) );

		$data = apply_filters( 'woocommerce_available_variation', array(), $product, $variation );
		$this->assertSame( array( 0.75, 2.75, 0.25, 0.75 ), array( $data['min_qty'], $data['max_qty'], $data['step'], $data['input_value'] ) );
	}

	/*
	|--------------------------------------------------------------------------
	| Availability and variations
	|--------------------------------------------------------------------------
	*/

	// Tests: stock below the minimum shows Out of stock, or Available on backorder when backorders are on.
	// Breaks: maybe_show_backorder_message unhooked.
	// Why: a shopper must not try to buy a minimum the store cannot ship.
	public function testStockBelowTheMinimumChangesTheAvailabilityText(): void {
		$product = $this->factories->simple_product( array( 'manage_stock' => true, 'stock_quantity' => 2 ) );
		$this->set_global_limits( array( 'min_qty' => 3 ) );
		$this->assertSame( 'out-of-stock', apply_filters( 'woocommerce_get_availability', array( 'availability' => 'In stock', 'class' => 'in-stock' ), wc_get_product( $product->get_id() ) )['class'] );
		$this->assertSame( 'Out of stock', wc_get_product( $product->get_id() )->get_availability()['availability'] );

		$product->set_backorders( 'yes' );
		$product->save();
		$this->assertSame( 'Available on backorder', wc_get_product( $product->get_id() )->get_availability()['availability'] );

		$this->set_global_limits( array( 'min_qty' => 2 ) );
		$this->assertNotSame( 'Available on backorder', wc_get_product( $product->get_id() )->get_availability()['availability'] );
	}

	// Tests: a variation's data carries the minimum, maximum, step and starting value.
	// Breaks: available_variation unhooked or a key renamed.
	// Why: the variation form's quantity box reads these keys.
	public function testTheVariationDataCarriesTheLimits(): void {
		$product   = $this->factories->variable_product( 1 );
		$variation = wc_get_product( $product->get_children()[0] );
		$this->set_global_limits( array( 'min_qty' => 2, 'max_qty' => 8, 'step' => 2 ) );

		$data = apply_filters( 'woocommerce_available_variation', array(), $product, $variation );
		$this->assertSame( array( 2, 8, 2, 2 ), array( $data['min_qty'], $data['max_qty'], $data['step'], $data['input_value'] ) );

		$this->set_global_limits( array( 'min_qty' => 0, 'max_qty' => 10, 'step' => 3 ) );
		$data = wc_get_product( $product->get_id() )->get_available_variation( $variation );
		$this->assertSame( array( 3, 9, 3, 3 ), array( $data['min_qty'], $data['max_qty'], $data['step'], $data['input_value'] ) );
	}

	// Tests: a variation with 3 in stock offers no more than 3, starts no higher, and offers its limits when it takes backorders.
	// Breaks: reading the stock of the parent product.
	// Why: the shopper could pick 10 and be refused by WooCommerce.
	public function testAVariationFollowsItsOwnStock(): void {
		$product   = $this->factories->variable_product( 1 );
		$variation = wc_get_product( $product->get_children()[0] );
		$variation->set_props( array( 'manage_stock' => true, 'stock_quantity' => 3 ) );
		$this->set_global_limits( array( 'min_qty' => 4, 'max_qty' => 10 ) );

		foreach ( array( 'no' => array( 3, 3 ), 'yes' => array( 4, 10 ) ) as $backorders => $limits ) {
			$variation->set_backorders( $backorders );
			$data = apply_filters( 'woocommerce_available_variation', array(), $product, $variation );
			$this->assertSame( $limits, array( $data['min_qty'], $data['max_qty'] ) );
		}
	}

	/*
	|--------------------------------------------------------------------------
	| Store API
	|--------------------------------------------------------------------------
	*/

	// Tests: the three Store API quantity filters return the product limits for a cart item and the default otherwise.
	// Breaks: the filters unhooked or the limit keys swapped.
	// Why: the block cart's quantity box reads these.
	public function testTheStoreApiQuantityFiltersReturnTheLimits(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 2, 'max_qty' => 8, 'step' => 2 ) );
		$item = array( 'product_id' => $product->get_id(), 'variation_id' => 0 );
		$p    = wc_get_product( $product->get_id() );

		$this->assertSame( 2, apply_filters( 'woocommerce_store_api_product_quantity_minimum', 1, $p, $item ) );
		$this->assertSame( 8, apply_filters( 'woocommerce_store_api_product_quantity_maximum', 99, $p, $item ) );
		$this->assertSame( 2, apply_filters( 'woocommerce_store_api_product_quantity_multiple_of', 1, $p, $item ) );
		$this->assertSame( 1, apply_filters( 'woocommerce_store_api_product_quantity_minimum', 1, $p, null ) );
	}

	// Tests: the Store API cart response carries the limits for each item.
	// Breaks: the filters not reaching the real route.
	// Why: this is what the block cart renders.
	public function testTheStoreApiCartRouteCarriesTheLimits(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 2, 'max_qty' => 8, 'step' => 2 ) );
		$this->put( $product->get_id(), 4 );

		$data   = rest_do_request( new \WP_REST_Request( 'GET', '/wc/store/v1/cart' ) )->get_data();
		$limits = $data['items'][0]['quantity_limits'];

		$this->assertSame( array( 2, 8, 2 ), array( $limits->minimum ?? $limits['minimum'], $limits->maximum ?? $limits['maximum'], $limits->multiple_of ?? $limits['multiple_of'] ) );
	}

	// Tests: with 3 in stock and a maximum of 10, the block cart stops at 3.
	// Breaks: the maximum replacing the stock WooCommerce counted.
	// Why: the shopper could raise the line past what the store has.
	public function testTheStoreApiMaximumStaysWithinTheStock(): void {
		$product = $this->factories->simple_product( array( 'manage_stock' => true, 'stock_quantity' => 3 ) );
		$this->set_global_limits( array( 'max_qty' => 10 ) );
		$this->put( $product->get_id(), 1 );

		$limits = (array) rest_do_request( new \WP_REST_Request( 'GET', '/wc/store/v1/cart' ) )->get_data()['items'][0]['quantity_limits'];
		$this->assertSame( 3, $limits['maximum'] );
	}

	/*
	|--------------------------------------------------------------------------
	| Errors
	|--------------------------------------------------------------------------
	*/

	// Tests: woocommerce_cart_has_errors prints our notice.
	// Breaks: output_errors unhooked.
	// Why: the shopper must read why checkout is blocked.
	public function testTheCartErrorsPrintOurNotice(): void {
		wcmmq_add_cart_notice( 'The minimum required quantity for Mug is 3.' );

		ob_start();
		do_action( 'woocommerce_cart_has_errors' );
		$this->assertStringContainsString( 'The minimum required quantity for Mug is 3.', ob_get_clean() );
	}

	// Tests: woocommerce_cart_has_errors prints only our notices.
	// Breaks: the cleanup of foreign notices.
	// Why: other errors are printed by WooCommerce itself, so they show twice.
	public function testTheCartErrorsPrintOnlyOurNotices(): void {
		wcmmq_add_cart_notice( 'Ours.' );
		wc_add_notice( 'Theirs.', 'error' );

		ob_start();
		do_action( 'woocommerce_cart_has_errors' );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Ours.', $html );
		$this->assertStringNotContainsString( 'Theirs.', $html );
	}

	// Tests: our notice prints on a block theme when another error was added before it.
	// Breaks: the notices passed to the template with a gap in their keys.
	// Why: the block notice template reads the first key, so the shopper would see an empty red box.
	public function testTheCartErrorsPrintOurNoticeAfterAnotherOnABlockTheme(): void {
		wc_add_notice( 'Theirs.', 'error' );
		wcmmq_add_cart_notice( 'Ours.' );
		add_filter(
			'wc_get_template',
			static fn( $template, $name ) => 'notices/error.php' === $name ? WC()->plugin_path() . '/templates/block-notices/error.php' : $template,
			10,
			2
		);

		ob_start();
		do_action( 'woocommerce_cart_has_errors' );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'wc-block-components-notice-banner', $html );
		$this->assertStringContainsString( 'Ours.', $html );
	}

	/*
	|--------------------------------------------------------------------------
	| Pro add-on compatibility
	|--------------------------------------------------------------------------
	*/

	// Tests: the static cart callbacks can be removed by class name exactly as the Pro add-on does.
	// Breaks: the callbacks becoming instance methods, closures, or moving priority.
	// Why: Pro replaces these checks; if removal fails both run and shoppers see double errors.
	public function testTheProAddOnCanRemoveTheStaticCartCallbacks(): void {
		$this->assertTrue( remove_filter( 'woocommerce_add_to_cart_validation', array( 'PluginEver\MinMaxQuantities\Cart', 'add_to_cart_validation' ), 20 ) );
		$this->assertTrue( remove_action( 'woocommerce_check_cart_items', array( 'PluginEver\MinMaxQuantities\Cart', 'check_cart_items' ), 20 ) );

		$this->assertFalse( has_filter( 'woocommerce_add_to_cart_validation', array( 'PluginEver\MinMaxQuantities\Cart', 'add_to_cart_validation' ) ) );
		$this->assertFalse( has_action( 'woocommerce_check_cart_items', array( 'PluginEver\MinMaxQuantities\Cart', 'check_cart_items' ) ) );
	}
}

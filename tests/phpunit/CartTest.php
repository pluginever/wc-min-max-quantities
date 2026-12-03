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

	// Tests: a step that does not divide the maximum leaves the input step at 1.
	// Breaks: the divisibility check removed.
	// Why: pinned as today's enforcement; T004 keeps it and only warns on save.
	public function testAStepThatDoesNotDivideTheMaximumFallsBackToOne(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'max_qty' => 10, 'step' => 3 ) );

		$args = $this->input( wc_get_product( $product->get_id() ) );

		$this->assertSame( 1, $args['step'] );
		$this->assertSame( 3, $args['min_value'] );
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

	// Tests: a grouped product does not get the step as its minimum.
	// Breaks: the grouped type check.
	// Why: the readme lists grouped products as supported.
	public function testAGroupedProductDoesNotGetTheStepAsMinimum(): void {
		$this->markTestSkipped( 'T004: set_quantity_args() checks is_type( \'group\' ), so a grouped product gets min_value = step.' );

		$child   = $this->factories->simple_product();
		$grouped = $this->factories->grouped_product( array( $child->get_id() ) );
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 2 ) );
		$this->assertSame( 0, $this->input( wc_get_product( $grouped->get_id() ) )['min_value'] );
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

	// Tests: outside an ajax add to cart the product id passes through unchanged.
	// Breaks: set_cart_quantity returning anything else on a normal request.
	// Why: WooCommerce adds whatever id this filter returns.
	public function testTheAddToCartProductIdIsUnchangedOutsideAjax(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 3 ) );

		$this->assertSame( 10, $this->hooked( 'woocommerce_add_to_cart_product_id', 'PluginEver\\MinMaxQuantities\\Cart', 'set_cart_quantity' ) );
		$this->assertSame( $product->get_id(), apply_filters( 'woocommerce_add_to_cart_product_id', $product->get_id() ) );
	}

	/**
	 * Run a callback inside WooCommerce's ajax add to cart, as a posted quantity.
	 *
	 * @param string   $quantity Posted quantity.
	 * @param callable $callback Callback; its return value is returned.
	 * @return mixed
	 */
	private function in_ajax_add_to_cart( string $quantity, callable $callback ) {
		$_POST['quantity'] = $quantity;
		$result            = null;
		remove_all_actions( 'wc_ajax_add_to_cart' );
		add_action(
			'wc_ajax_add_to_cart',
			static function () use ( $callback, &$result ) {
				$result = $callback();
			}
		);
		do_action( 'wc_ajax_add_to_cart' );

		return $result;
	}

	// Tests: on an ajax add to cart with a non-numeric quantity the product id still comes through.
	// Breaks: set_cart_quantity returning the quantity instead of the product id on the ajax endpoint.
	// Why: WooCommerce validates and adds whatever id this filter returns; a zero id lost the real product.
	public function testTheAddToCartProductIdSurvivesAnAjaxAddWithABadQuantity(): void {
		$product = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 3 ) );

		$this->assertSame( $product->get_id(), $this->in_ajax_add_to_cart( 'abc', static fn() => apply_filters( 'woocommerce_add_to_cart_product_id', $product->get_id() ) ) );
	}

	// Tests: an ajax add of a real product with a non-numeric quantity is refused with the minimum notice, under unsaved settings.
	// Breaks: the product id filter turning the id into 0, so validation builds its notice from no product.
	// Why: any visitor could post quantity=abc for any product and get a fatal error page.
	public function testAnAjaxAddOfARealProductWithABadQuantityIsRefusedWithoutAFatal(): void {
		$product = $this->factories->simple_product( array( 'name' => 'Mug' ) );
		array_map( 'delete_option', array( 'wcmmq_min_qty', 'wcmmq_max_qty', 'wcmmq_step' ) );

		$passed = $this->in_ajax_add_to_cart(
			'abc',
			function () use ( $product ) {
				return $this->validate( apply_filters( 'woocommerce_add_to_cart_product_id', $product->get_id() ), wc_stock_amount( 'abc' ) );
			}
		);

		$this->assertFalse( $passed );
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
		$this->markTestSkipped( 'T004: add_to_cart_validation() compares (int) of two HTML price strings, both 0, so the add passes.' );

		$a = $this->factories->simple_product();
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'max_cart_total' => 50 ) );
		$this->put( $a->get_id(), 6 );
		$this->cart()->calculate_totals();
		$this->assertFalse( $this->validate( $a->get_id(), 1 ) );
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
		remove_filter( 'woocommerce_add_to_cart_quantity', array( 'PluginEver\MinMaxQuantities\Cart', 'set_loop_add_to_cart_quantity' ), 10 );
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
		$this->markTestSkipped( 'T004: min_total is cast to int, so a 49.99 minimum is enforced as 49 and a 49.50 cart passes.' );

		$product = $this->factories->simple_product( array( 'regular_price' => '9.90' ) );
		$this->set_global_limits( array( 'min_qty' => 0, 'step' => 0, 'min_cart_total' => '49.99' ) );
		$this->put( $product->get_id(), 5 );
		$this->assertCount( 1, $this->check() );
	}

	// Tests: an excluded product is not checked itself but still counts toward the order quantity; an all-excluded cart is not checked.
	// Breaks: either behaviour changed.
	// Why: pinned for T004, which decides against the readme.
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
		$this->assertSame( array( 3, 1, 3 ), array( $data['min_qty'], $data['step'], $data['input_value'] ) );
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
		$this->markTestSkipped( 'T004: output_errors() unsets $notice[ $i ] instead of $notices[ $i ], so foreign notices are printed too.' );

		wcmmq_add_cart_notice( 'Ours.' );
		wc_add_notice( 'Theirs.', 'error' );

		ob_start();
		do_action( 'woocommerce_cart_has_errors' );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Ours.', $html );
		$this->assertStringNotContainsString( 'Theirs.', $html );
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

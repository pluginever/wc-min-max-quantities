<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

use PluginEver\MinMaxQuantitiesPro\Products;

/**
 * Tests for the limits message on the product page (S06).
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class ProductsTest extends TestCase {

	/**
	 * Turn the message on at a position and load Pro as a request does.
	 *
	 * @param string $hook    Add to cart form action the message prints on.
	 * @return void
	 */
	protected function enable_message( string $position = 'after' ): void {
		update_option( 'wcmmq_enable_product_message', 'yes' );
		update_option( 'wcmmq_product_message_position', $position );
		update_option( 'wcmmq_rules_conditions_message', 'Please note:' );
		$this->boot_pro();
	}

	/**
	 * Print the add to cart form hook for a product.
	 *
	 * @param \WC_Product $product  Product.
	 * @param string      $hook    Add to cart form action the message prints on.
	 * @return string
	 */
	protected function render( \WC_Product $product, string $hook = 'woocommerce_after_add_to_cart_form' ): string {
		$GLOBALS['product'] = $product;
		wp_cache_flush();

		return $this->output( static function () use ( $hook ) {
			do_action( $hook );
		} );
	}

	// -- Message ------------------------------------------------------------

	// Tests: with the message on, the product page prints the message and the product's limits, in order, after the add to cart form.
	// Breaks: display_message, get_min_max_limits, or their order and labels.
	// Why: S06: shoppers would not see the rules before they try to add to the cart.
	public function testMessageListsLimitsAfterTheForm(): void {
		$this->enable_message();
		update_option( 'wcmmq_min_qty', '2' );
		update_option( 'wcmmq_max_qty', '10' );
		update_option( 'wcmmq_step', '2' );
		update_option( 'wcmmq_min_total', '5' );
		$product = $this->factories->simple_product();

		$this->assertSame(
			'<div class="wcmmq-product-message"><p>Please note:</p>' . "\n" . '<ul><li>Minimum quantity: 2</li><li>Maximum quantity: 10</li><li>Minimum total: 5</li><li>Step: 2</li></ul></div>',
			$this->render( $product, 'woocommerce_after_add_to_cart_form' )
		);
		$this->assertSame( '', $this->render( $product, 'woocommerce_before_add_to_cart_form' ) );
	}

	// Tests: with only the switch saved, the message opens with the default heading.
	// Breaks: wcmmq_rules_conditions_message read without a default.
	// Why: the settings screen saves only what changed, so switching the message on would print nothing.
	public function testMessageFallsBackToTheDefaultHeading(): void {
		$this->enable_message();
		delete_option( 'wcmmq_rules_conditions_message' );
		update_option( 'wcmmq_min_qty', '2' );

		$this->assertStringContainsString( '<p>Please note the following rules and conditions:</p>', $this->render( $this->factories->simple_product() ) );
	}

	// Tests: the "before" position prints the message before the add to cart form and not after it.
	// Breaks: the hook name built from wcmmq_product_message_position.
	// Why: the display position setting would do nothing.
	public function testMessageBeforeTheForm(): void {
		$this->enable_message( 'before' );
		update_option( 'wcmmq_min_qty', '2' );
		$product = $this->factories->simple_product();

		$this->assertStringContainsString( '<li>Minimum quantity: 2</li>', $this->render( $product, 'woocommerce_before_add_to_cart_form' ) );
		$this->assertSame( '', $this->render( $product, 'woocommerce_after_add_to_cart_form' ) );
	}

	// Tests: the minimum and maximum quantity labels come from their settings.
	// Breaks: get_min_max_limits not reading wcmmq_min_qty_label or wcmmq_max_qty_label.
	// Why: S06 labels the store owner set would be ignored.
	public function testMessageUsesTheLabelSettings(): void {
		$this->enable_message();
		update_option( 'wcmmq_min_qty_label', 'At least' );
		update_option( 'wcmmq_max_qty_label', 'At most' );
		update_option( 'wcmmq_min_qty', '2' );
		update_option( 'wcmmq_max_qty', '6' );

		$this->assertStringContainsString( '<ul><li>At least: 2</li><li>At most: 6</li></ul>', $this->render( $this->factories->simple_product() ) );
	}

	// Tests: no message for an excluded product or when the message text is empty.
	// Breaks: the early returns in display_message.
	// Why: excluded products would show rules that do not apply to them.
	public function testNoMessageForExcludedProductOrEmptyText(): void {
		$this->enable_message();
		update_option( 'wcmmq_min_qty', '2' );
		$excluded = $this->factories->simple_product();
		update_post_meta( $excluded->get_id(), '_wcmmq_disable', 'yes' );

		$this->assertSame( '', $this->render( $excluded ) );
		update_option( 'wcmmq_rules_conditions_message', '' );
		$this->assertSame( '', $this->render( $this->factories->simple_product() ) );
	}

	// Tests: with the message switched off, Products is not loaded and nothing prints.
	// Breaks: Plugin::on_init booting Products whatever wcmmq_enable_product_message says.
	// Why: the on/off switch of S06 would do nothing.
	public function testMessageOffPrintsNothing(): void {
		update_option( 'wcmmq_enable_product_message', 'no' );
		update_option( 'wcmmq_rules_conditions_message', 'Please note:' );
		update_option( 'wcmmq_min_qty', '2' );
		$this->boot_pro();

		$this->assertFalse( has_filter( 'woocommerce_available_variation', array( wc_min_max_quantities()->make( Products::class ), 'add_variation_message' ) ) );
		$this->assertSame( '', $this->render( $this->factories->simple_product() ) );
	}

	// Tests: each variation's data carries its own message with the variation's limits.
	// Breaks: add_variation_message not passing the variation to wcmmq_get_product_limits().
	// Why: shoppers switching variation would see the parent's rules or none.
	public function testVariationDataCarriesItsMessage(): void {
		$this->enable_message();
		$product   = $this->factories->variable_product( 2 );
		$variation = wc_get_product( $product->get_children()[0] );
		update_post_meta( $variation->get_id(), '_wcmmq_enable', 'yes' );
		update_post_meta( $variation->get_id(), '_wcmmq_max_qty', 4 );
		wp_cache_flush();

		$data = apply_filters( 'woocommerce_available_variation', array(), $product, $variation );
		$this->assertStringContainsString( '<ul><li>Maximum quantity: 4</li></ul>', $data['wcmmq_message'] );

		update_post_meta( $variation->get_id(), '_wcmmq_disable', 'yes' );
		wp_cache_flush();
		$data = apply_filters( 'woocommerce_available_variation', array(), $product, $variation );
		$this->assertArrayNotHasKey( 'wcmmq_message', $data );
	}

	// -- Filters ------------------------------------------------------------

	/**
	 * Filters of the limits message: old name and new name.
	 *
	 * @return array
	 */
	public function message_filters(): array {
		return array(
			'product text'   => array( 'wcmmq_product_rules_and_conditions_message', 'wc_min_max_quantities_product_rules_and_conditions_message' ),
			'variation text' => array( 'wcmmq_product_variation_rules_and_conditions_message', 'wc_min_max_quantities_product_variation_rules_and_conditions_message' ),
			'list rows'      => array( 'wcmmq_product_message_limits', 'wc_min_max_quantities_product_message_limits' ),
			'list html'      => array( 'wcmmq_product_message_limits_html', 'wc_min_max_quantities_product_message_limits_html' ),
		);
	}

	/**
	 * Run a message filter by name and return what the product or variation shows.
	 *
	 * @param string $hook Filter to answer.
	 * @return string
	 */
	protected function message_with( string $hook ): string {
		$this->enable_message();
		update_option( 'wcmmq_min_qty', '2' );
		add_filter( $hook, static function ( $value, $id, $limits ) {
			return is_array( $value ) ? array( array( 'label' => 'Changed ', 'value' => $limits['min_qty'], 'priority' => 0 ) ) : 'Changed 2';
		}, 10, 3 );

		if ( false === strpos( $hook, 'variation' ) ) {
			return $this->render( $this->factories->simple_product() );
		}

		$product = $this->factories->variable_product( 1 );
		wp_cache_flush();

		return apply_filters( 'woocommerce_available_variation', array(), $product, wc_get_product( $product->get_children()[0] ) )['wcmmq_message'];
	}

	// Tests: each part of the message can be changed through a filter with the plugin's hook prefix.
	// Breaks: a filter fired without $this->app, so it loses the prefix.
	// Why: every other hook of the plugin starts with wc_min_max_quantities_.
	/**
	 * @dataProvider message_filters
	 */
	public function testMessageFiltersUseThePluginPrefix( string $old, string $new ): void {
		$this->assertStringContainsString( 'Changed 2', $this->message_with( $new ) );
	}

	// Tests: the filter names of 1.1.6 to 1.3.2 still change the message, with a deprecation notice.
	// Breaks: a name missing from the deprecated filters map.
	// Why: a store's own code for these filters would stop working without a word.
	/**
	 * @dataProvider message_filters
	 */
	public function testOldMessageFiltersStillWork( string $old, string $new ): void {
		$this->setExpectedDeprecated( $old );
		$this->assertStringContainsString( 'Changed 2', $this->message_with( $old ) );
	}

	// -- Scripts ------------------------------------------------------------

	// Tests: the variation message script loads on a variable product's page only.
	// Breaks: the is_product() or is_type( 'variable' ) condition.
	// Why: the variation message would not update, or the script would load on every page.
	public function testFrontendScriptOnVariableProductPageOnly(): void {
		$this->enable_message();
		$variable = $this->factories->variable_product( 2 );
		$simple   = $this->factories->simple_product();

		$this->go_to( get_permalink( $simple->get_id() ) );
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'wcmmq-pro-frontend', 'enqueued' ) );

		$this->go_to( get_permalink( $variable->get_id() ) );
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'wcmmq-pro-frontend', 'enqueued' ) );
	}
}

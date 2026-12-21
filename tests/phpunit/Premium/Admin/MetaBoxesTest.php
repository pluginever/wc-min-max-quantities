<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Admin;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for Pro's fields on the category screens and the product edit screen.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Admin
 */
class MetaBoxesTest extends TestCase {

	/**
	 * Load the admin and WooCommerce's meta box field helpers.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		require_once WC_ABSPATH . 'includes/admin/wc-meta-box-functions.php';
		$this->load_admin();
	}

	/**
	 * Make a product the one being edited.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	protected function edit( \WC_Product $product ): void {
		$GLOBALS['post']           = get_post( $product->get_id() );
		$GLOBALS['thepostid']      = $product->get_id();
		$GLOBALS['product_object'] = $product;
	}

	// Tests: the add category form offers every product and category limit field.
	// Breaks: a field dropped, renamed or left disabled in free's Categories::render_fields.
	// Why: category_fields_save reads these names; a missing one cannot be set on a new category.
	public function testAddCategoryFields(): void {
		$html = $this->output( static function () {
			do_action( 'product_cat_add_form_fields', 'product_cat' );
		} );

		foreach ( array( 'product_limits', 'min_qty', 'max_qty', 'min_total', 'max_total', 'step', 'category_limits', 'min_cat_qty', 'max_cat_qty', 'min_cat_total', 'max_cat_total', 'min_cat_products', 'max_cat_products' ) as $key ) {
			$this->assertStringContainsString( 'name="wcmmq_' . $key . '"', $html );
		}
		$this->assertStringNotContainsString( 'disabled', $html );
		$this->assertStringNotContainsString( 'Upgrade to Pro', $html );
	}

	// Tests: the edit category form shows each saved term meta value and the checked switches.
	// Breaks: the term meta read in free's Categories::render_fields, or a saved 0 shown as a limit.
	// Why: saved category limits would show blank and be wiped on the next save.
	public function testEditCategoryFieldsShowSavedValues(): void {
		$term_id = $this->factories->category( array( 'product_limits' => 'yes', 'min_qty' => '3', 'max_cat_total' => '99.5', 'max_cat_products' => '4', 'max_qty' => '0' ) );
		$html    = $this->output( static function () use ( $term_id ) {
			do_action( 'product_cat_edit_form_fields', get_term( $term_id ), 'product_cat' );
		} );

		$this->assertMatchesRegularExpression( '/name="wcmmq_product_limits"[^>]*checked=\'checked\'/', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="wcmmq_category_limits"[^>]*checked=\'checked\'/', $html );
		$this->assertStringContainsString( 'name="wcmmq_min_qty" id="wcmmq_min_qty" value="3"', $html );
		$this->assertStringContainsString( 'name="wcmmq_max_qty" id="wcmmq_max_qty" value=""', $html );
		$this->assertStringContainsString( 'name="wcmmq_max_cat_total" id="wcmmq_max_cat_total" value="99.5"', $html );
		$this->assertStringContainsString( 'name="wcmmq_max_cat_products" id="wcmmq_max_cat_products" value="4"', $html );
	}

	// Tests: both category forms carry the nonce the save checks.
	// Breaks: render_category_nonce unhooked from either form.
	// Why: without it no category limit is ever saved.
	public function testBothCategoryFormsCarryTheNonce(): void {
		foreach ( array( 'product_cat_add_form', 'product_cat_edit_form' ) as $hook ) {
			$html = $this->output( static function () use ( $hook ) {
				do_action( $hook );
			} );

			$this->assertStringContainsString( 'name="wcmmq_category_limits_nonce"', $html );
		}
	}

	// Tests: a saved decimal quantity shows in a field that accepts decimals.
	// Breaks: a whole-number step on any limit field.
	// Why: the browser refuses to submit the form, so the category cannot be updated at all.
	public function testDecimalLimitsCanBeSubmitted(): void {
		$term_id = $this->factories->category( array( 'product_limits' => 'yes', 'min_qty' => '2.5' ) );
		$html    = $this->output( static function () use ( $term_id ) {
			do_action( 'product_cat_edit_form_fields', get_term( $term_id ), 'product_cat' );
		} );

		$this->assertStringContainsString( 'value="2.5"', $html );
		$this->assertSame( 11, preg_match_all( '/<input type="number"[^>]*step="any"/', $html ) );
	}

	// Tests: the product's limits tab gets the minimum and maximum total fields with the saved values.
	// Breaks: product_data_tab or the free hook it attaches to.
	// Why: store owners could not set product totals (L04). Pinned: it calls wc_enqueue_js, deprecated since WooCommerce 10.4.
	public function testProductTabTotals(): void {
		$this->setExpectedDeprecated( 'wc_enqueue_js' );
		$product = $this->factories->simple_product();
		update_post_meta( $product->get_id(), '_wcmmq_min_total', '12' );
		$this->edit( $product );
		$html = $this->output( static function () {
			do_action( 'wc_min_max_quantities_override_settings_bottom' );
		} );

		$this->assertMatchesRegularExpression( '/name="_wcmmq_min_total"[^>]*value="12"/', $html );
		$this->assertStringContainsString( 'name="_wcmmq_max_total"', $html );
	}

	// Tests: the after-override section offers ignore category rules on every product, and allow combination only on a variable one.
	// Breaks: the is_type( 'variable' ) check in after_override_settings.
	// Why: allow combination means nothing on a simple product; hiding it on a variable one removes the feature.
	public function testAfterOverrideSection(): void {
		$simple = $this->factories->simple_product();
		$this->edit( $simple );
		$html = $this->output( static function () {
			do_action( 'wc_min_max_quantities_after_override_settings' );
		} );
		$this->assertStringContainsString( 'name="_wcmmq_ignore_category_rules"', $html );
		$this->assertStringNotContainsString( '_wcmmq_allow_combination', $html );

		$variable = $this->factories->variable_product( 1 );
		update_post_meta( $variable->get_id(), '_wcmmq_allow_combination', 'yes' );
		$this->edit( $variable );
		$html = $this->output( static function () {
			do_action( 'wc_min_max_quantities_after_override_settings' );
		} );
		$this->assertMatchesRegularExpression( '/name="_wcmmq_allow_combination"[^>]*checked=\'checked\'/', $html );
	}

	// Tests: each variation panel carries its saved limits under indexed names, and hides the overrides until enabled.
	// Breaks: the meta reads, the [$loop] names save_variation_settings expects, or the display toggle.
	// Why: variation limits (L11) could not be set or would save to the wrong variation.
	public function testVariationPanel(): void {
		$product   = $this->factories->variable_product( 1 );
		$variation = get_post( $product->get_children()[0] );
		update_post_meta( $variation->ID, '_wcmmq_max_qty', '7' );
		$panel = function () use ( $variation ) {
			return $this->output( static function () use ( $variation ) {
				do_action( 'woocommerce_product_after_variable_attributes', 3, array(), $variation );
			} );
		};

		$html = $panel();
		foreach ( array( 'disable', 'enable', 'min_qty', 'max_qty', 'step', 'min_total', 'max_total', 'ignore_category_rules' ) as $key ) {
			$this->assertStringContainsString( 'name="var_wcmmq_' . $key . '[3]"', $html );
		}
		$this->assertMatchesRegularExpression( '/name="var_wcmmq_max_qty\[3\]"[^>]*value="7"/', $html );
		$this->assertStringContainsString( 'wcmmq-override-settings" style="display:none', $html );

		update_post_meta( $variation->ID, '_wcmmq_enable', 'yes' );
		$this->assertStringNotContainsString( 'wcmmq-override-settings" style="display:none', $panel() );
	}
}

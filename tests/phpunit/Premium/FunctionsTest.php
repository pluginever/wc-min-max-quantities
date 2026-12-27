<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

/**
 * Tests for the deprecated functions, which answer from the limits service.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class FunctionsTest extends TestCase {

	// -- Role limits --------------------------------------------------------

	// Tests: the three role limit types offered on the roles tab.
	// Breaks: a type renamed or dropped.
	// Why: a saved role typed to a missing key would match nothing in set_product_limits.
	public function testRoleLimitTypes(): void {
		$this->assertSame( array( 'store_wide', 'products', 'categories' ), array_keys( wcmmq_pro_get_role_limit_types() ) );
	}

	// Tests: the default role limits are off with every value empty, and the filter can change them.
	// Breaks: a default turned on, a key dropped, or the filter removed.
	// Why: a role never configured would get limits, or code reading a key would warn.
	public function testDefaultRoleLimits(): void {
		$defaults = wcmmq_pro_get_default_role_limits();
		$this->assertSame( 'no', $defaults['enable_limits'] );
		$this->assertSame( array( 'enable_limits', 'limit_type', 'product_ids', 'category_ids', 'allow_combination', 'min_qty', 'max_qty', 'min_total', 'max_total', 'step', 'min_cart_qty', 'max_cart_qty', 'min_cart_total', 'max_cart_total', 'ignore_cat_limits' ), array_keys( $defaults ) );

		add_filter( 'wc_min_max_quantities_default_role_limits', static function ( $limits ) { $limits['min_qty'] = '4'; return $limits; } );
		$this->assertSame( '4', wcmmq_pro_get_role_limits( 'editor' )['min_qty'] );
	}

	// Tests: limits are found by role name, and by user ID through the user's role, with id lists parsed to integers.
	// Breaks: the role lookup or wp_parse_id_list on product_ids and category_ids.
	// Why: role limits would apply to nobody, or id comparisons in the cart would fail.
	public function testRoleLimitsByRoleAndByUser(): void {
		$this->factories->role_limits( 'customer', array( 'min_qty' => '3', 'product_ids' => array( '5', '7' ), 'category_ids' => '9,11' ) );
		$user_id = self::factory()->user->create( array( 'role' => 'customer' ) );

		$by_role = wcmmq_pro_get_role_limits( 'customer' );
		$this->assertSame( '3', $by_role['min_qty'] );
		$this->assertSame( array( 5, 7 ), $by_role['product_ids'] );
		$this->assertSame( array( 9, 11 ), $by_role['category_ids'] );
		$this->assertSame( $by_role, wcmmq_pro_get_role_limits( $user_id ) );
		$this->assertSame( 'no', wcmmq_pro_get_role_limits( 'editor' )['enable_limits'] );
	}

	// Tests: a guest asking for role limits gets the defaults and no PHP notice.
	// Breaks: reading $user->roles when get_user_by() returns false.
	// Why: any code calling the function for a visitor that is not signed in would warn, or fatal on PHP 8 with strict handlers.
	public function testGuestGetsDefaultRoleLimitsWithoutNotice(): void {
		$this->factories->role_limits( 'customer', array( 'enable_limits' => 'yes', 'min_qty' => '3' ) );
		wp_set_current_user( 0 );

		$this->assertSame( 'no', wcmmq_pro_get_role_limits()['enable_limits'] );
	}

	// -- Titles -------------------------------------------------------------

	// Tests: product and category titles read "(#id) name", and an unknown id gives an empty string.
	// Breaks: the sprintf format or the missing-object guard.
	// Why: the selected products and categories on the roles tab would show wrong or fatal.
	public function testProductAndCategoryTitles(): void {
		$product  = $this->factories->simple_product( array( 'name' => 'Mug &amp; Cup' ) );
		$category = $this->factories->category();

		$this->assertSame( '(#' . $product->get_id() . ') ' . html_entity_decode( $product->get_formatted_name() ), wcmmq_pro_get_product_title( $product->get_id() ) );
		$this->assertSame( '(#' . $category . ') ' . get_term( $category )->name, wcmmq_pro_get_category_title( $category ) );
		$this->assertSame( '', wcmmq_pro_get_product_title( 999999 ) );
		$this->assertSame( '', wcmmq_pro_get_category_title( 999999 ) );
	}

	// -- Exclusions ---------------------------------------------------------

	// Tests: category rules are ignored when the variation or the parent says so, and the filter can change the answer.
	// Breaks: the variation or parent meta read, or the filter removed.
	// Why: the "Ignore Category limits" switch at product and variation level would do nothing.
	public function testCategoryRuleExclusion(): void {
		$product   = $this->factories->variable_product( 2 );
		$variation = $product->get_children()[0];

		$this->assertFalse( wcmmq_pro_is_category_rule_excluded( $product->get_id(), $variation ) );
		update_post_meta( $variation, '_wcmmq_ignore_category_rules', 'yes' );
		$this->assertTrue( wcmmq_pro_is_category_rule_excluded( $product->get_id(), $variation ) );
		$this->assertFalse( wcmmq_pro_is_category_rule_excluded( $product->get_id() ) );
		update_post_meta( $product->get_id(), '_wcmmq_ignore_category_rules', 'yes' );
		$this->assertTrue( wcmmq_pro_is_category_rule_excluded( $product->get_id() ) );

		add_filter( 'wc_min_max_quantities_pro_is_category_rule_excluded', '__return_false' );
		$this->assertFalse( wcmmq_pro_is_category_rule_excluded( $product->get_id() ) );
	}

	// Tests: a product is excluded from limits when the variation or the parent is.
	// Breaks: the variation or parent _wcmmq_disable read.
	// Why: excluded products (L12) would still be limited on add to cart.
	public function testProductRuleExclusion(): void {
		$product   = $this->factories->variable_product( 2 );
		$variation = $product->get_children()[0];

		$this->assertFalse( wcmmq_pro_is_product_rule_excluded( $product->get_id(), $variation ) );
		update_post_meta( $variation, '_wcmmq_disable', 'yes' );
		$this->assertTrue( wcmmq_pro_is_product_rule_excluded( $product->get_id(), $variation ) );
		$this->assertFalse( wcmmq_pro_is_product_rule_excluded( $product->get_id() ) );
		update_post_meta( $product->get_id(), '_wcmmq_disable', 'yes' );
		$this->assertTrue( wcmmq_pro_is_product_rule_excluded( $product->get_id() ) );
	}

	// -- Category limits ----------------------------------------------------

	// Tests: category limits are read from term meta, amounts with decimals and numbers whole, only when the category enables them and the store has not turned them off.
	// Breaks: the _wcmmq_category_limits switch, the storewide switch, or a renamed term meta key.
	// Why: category totals (L10) would apply when off, or never.
	public function testCategoryLimits(): void {
		$category = $this->factories->category( array( 'min_cat_qty' => 2, 'max_cat_qty' => 8, 'min_cat_total' => '10.5', 'max_cat_total' => 90, 'min_cat_products' => 1, 'max_cat_products' => 4 ) );
		$this->assertFalse( wcmmq_pro_get_category_limits( $category ) );

		update_term_meta( $category, '_wcmmq_category_limits', 'yes' );
		$this->assertSame(
			array( 'min_qty' => 2, 'max_qty' => 8, 'min_total' => 10.5, 'max_total' => 90.0, 'min_products' => 1, 'max_products' => 4 ),
			wcmmq_pro_get_category_limits( $category )
		);

		update_option( 'wcmmq_ignore_category_limits', 'yes' );
		$this->assertFalse( wcmmq_pro_get_category_limits( $category ) );
	}

	// Tests: a guest gets no role limits, even when a filter enables them by default.
	// Breaks: the guest check in get_role_limits() going missing.
	// Why: role limits are for customers with a role, so a guest keeps the store's limits.
	public function testGuestHasNoRoleLimits(): void {
		add_filter(
			'wc_min_max_quantities_default_role_limits',
			static function ( $limits ) {
				$limits['enable_limits'] = 'yes';
				return $limits;
			}
		);

		wp_set_current_user( 0 );
		$this->assertSame( 'no', wc_min_max_quantities()->pro_limits->get_role_limits()['enable_limits'] );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		$this->assertSame( 'yes', wc_min_max_quantities()->pro_limits->get_role_limits()['enable_limits'] );
	}
}

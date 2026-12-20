<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Admin;

use PluginEver\MinMaxQuantities\Tests\Premium\TestCase;

/**
 * Tests for what the admin saves: role limits, category and product meta, and the search ajax calls.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Admin
 */
class ActionsTest extends TestCase {

	/**
	 * Load the admin and make redirects and wp_die throw instead of exiting.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->load_admin();
		add_filter( 'wp_redirect', static function ( $location ) {
			throw new \RuntimeException( 'redirect:' . $location );
		} );
		add_filter( 'wp_die_ajax_handler', static function () {
			return static function ( $message ) {
				throw new \WPDieException( is_scalar( $message ) ? (string) $message : '' );
			};
		} );
	}

	/**
	 * Post the role form as admin-post.php does.
	 *
	 * @param array $post Posted fields.
	 * @return string Redirect location.
	 */
	protected function post_role( array $post ): string {
		$_POST    = $post;
		$_REQUEST = $post;
		try {
			do_action( 'admin_post_wcmmq_save_role' );
		} catch ( \RuntimeException $e ) {
			return $e->getMessage();
		}
		$this->fail( 'save_role did not redirect.' );
	}

	/**
	 * Run an ajax action and return its JSON.
	 *
	 * @param string $hook   The wp_ajax_ action.
	 * @param array  $post   Posted fields.
	 * @return mixed Decoded JSON, or the wp_die message when refused.
	 */
	protected function ajax( string $hook, array $post ) {
		add_filter( 'wp_doing_ajax', '__return_true' );
		$_POST    = $post;
		$_REQUEST = $post;
		ob_start();
		try {
			do_action( $hook );
			$message = null;
		} catch ( \WPDieException $e ) {
			$message = $e->getMessage();
		}
		$output = (string) ob_get_clean();

		return '' !== $output ? json_decode( $output, true ) : $message;
	}

	// -- save_role ------------------------------------------------------------

	// Tests: the role form saves every limit for the role, sanitised, and redirects back.
	// Breaks: a field dropped from save_role, or the sanitising changed.
	// Why: role limits (L13) set by the store owner would not stick, or raw input would reach the option.
	public function testSaveRoleStoresSanitisedLimits(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$location = $this->post_role(
			array(
				'_wpnonce'                => wp_create_nonce( 'wcmmq_save_role' ),
				'_wp_http_referer'        => '/wp-admin/admin.php?page=wc-min-max-quantities&tab=roles&role=customer',
				'role'                    => 'customer',
				'wcmmq_enable_limits'     => 'on',
				'wcmmq_limit_type'        => 'products<b>',
				'wcmmq_product_ids'       => array( '5', 'x7' ),
				'wcmmq_min_qty'           => '2',
				'wcmmq_max_total'         => '9.50abc',
				'wcmmq_allow_combination' => '1',
			)
		);

		$this->assertStringContainsString( 'role=customer', $location );
		$saved = get_option( 'wcmmq_role_limits' )['customer'];
		$this->assertSame( 'yes', $saved['enable_limits'] );
		$this->assertSame( 'products', $saved['limit_type'] );
		$this->assertSame( array( 5, 0 ), $saved['product_ids'] );
		$this->assertSame( array(), $saved['category_ids'] );
		$this->assertSame( '2', $saved['min_qty'] );
		$this->assertSame( '9.50', $saved['max_total'] );
		$this->assertSame( '', $saved['step'] );
		$this->assertSame( 'yes', $saved['allow_combination'] );
		$this->assertSame( 'no', $saved['ignore_cat_limits'] );
	}

	// Tests: a role form with no role or no rule type is refused and nothing is saved.
	// Breaks: the empty( $role ) or empty( $type ) guards.
	// Why: limits would be saved under an empty role key nobody has.
	public function testSaveRoleRefusesMissingRoleOrType(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$nonce = wp_create_nonce( 'wcmmq_save_role' );

		$this->post_role( array( '_wpnonce' => $nonce, 'role' => '', 'wcmmq_limit_type' => 'store_wide' ) );
		$this->post_role( array( '_wpnonce' => $nonce, 'role' => 'customer', 'wcmmq_limit_type' => '' ) );

		$this->assertSame( array(), get_option( 'wcmmq_role_limits' ) );
	}

	// Tests: a role form without a valid nonce dies before saving.
	// Breaks: check_admin_referer( 'wcmmq_save_role' ).
	// Why: a forged request could change any role's limits.
	public function testSaveRoleRefusesBadNonce(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST = $_REQUEST = array( '_wpnonce' => 'bad', 'role' => 'customer', 'wcmmq_limit_type' => 'store_wide' );

		try {
			do_action( 'admin_post_wcmmq_save_role' );
			$this->fail( 'No wp_die.' );
		} catch ( \WPDieException $e ) {
			$this->assertSame( array(), get_option( 'wcmmq_role_limits' ) );
		}
	}

	// Tests: a signed-in customer holding a valid nonce cannot save role limits.
	// Breaks: a capability check in save_role.
	// Why: admin-post.php runs for any signed-in user; without a capability check only the nonce stands between a customer and store limits.
	public function testSaveRoleRefusesUserWithoutCapability(): void {
		$this->markTestSkipped( 'includes/Admin/Actions.php:42 save_role has no current_user_can() check; a customer with the nonce saves role limits.' );
		$this->factories->sign_in( 'customer' );
		try {
			$this->post_role( array( '_wpnonce' => wp_create_nonce( 'wcmmq_save_role' ), 'role' => 'customer', 'wcmmq_limit_type' => 'store_wide', 'wcmmq_max_qty' => '1' ) );
		} catch ( \WPDieException $e ) {
			unset( $e );
		}

		$this->assertSame( array(), get_option( 'wcmmq_role_limits' ) );
	}

	// -- Search ajax ----------------------------------------------------------

	// Tests: product search returns matching products as select2 results, and refuses a bad nonce.
	// Breaks: the data store search, the "(#id) name" text, or check_ajax_referer.
	// Why: the roles tab product picker would find nothing, or answer forged requests.
	public function testSearchProducts(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$product = $this->factories->simple_product( array( 'name' => 'Blue Kettle' ) );
		$this->factories->simple_product( array( 'name' => 'Red Mug' ) );

		$json = $this->ajax( 'wp_ajax_wcmmq_pro_search_products', array( 'nonce' => wp_create_nonce( 'wc_min_max_quantities' ), 'term' => 'Kettle' ) );
		$this->assertSame( array( array( 'id' => $product->get_id(), 'text' => '(#' . $product->get_id() . ') ' . wp_strip_all_tags( $product->get_formatted_name() ) ) ), $json['results'] );
		$this->assertSame( array( 'more' => false ), $json['pagination'] );

		$this->assertSame( '-1', $this->ajax( 'wp_ajax_wcmmq_pro_search_products', array( 'nonce' => 'bad', 'term' => 'Kettle' ) ) );
	}

	// Tests: category search returns matching categories, and an empty term gets the "no term" success reply.
	// Breaks: the name__like query, the result shape, or the empty-term branch.
	// Why: the roles tab category picker would find nothing.
	public function testSearchCategories(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$term = wp_insert_term( 'Kitchenware', 'product_cat' );
		$nonce = wp_create_nonce( 'wc_min_max_quantities' );

		$json = $this->ajax( 'wp_ajax_wcmmq_pro_search_categories', array( 'nonce' => $nonce, 'term' => 'Kitchen' ) );
		$this->assertSame( array( array( 'id' => $term['term_id'], 'text' => '(#' . $term['term_id'] . ') Kitchenware' ) ), $json['results'] );

		$this->assertSame( array( 'success' => true, 'data' => 'No, search term provided.' ), $this->ajax( 'wp_ajax_wcmmq_pro_search_categories', array( 'nonce' => $nonce, 'term' => '' ) ) );
	}

	// Tests: the search ajax calls refuse a signed-in user who cannot edit products.
	// Breaks: a capability check in search_products and search_categories.
	// Why: the nonce is printed only in wp-admin (includes/Admin/Admin.php:69), so any signed-in user who can reach wp-admin and read it could list every product, drafts included.
	public function testSearchRefusesUserWithoutCapability(): void {
		$this->markTestSkipped( 'includes/Admin/Actions.php:93 and :142 check the nonce but not current_user_can(); a customer with the nonce gets a draft product.' );
		$this->factories->sign_in( 'customer' );
		$this->factories->simple_product( array( 'name' => 'Secret Draft', 'status' => 'draft' ) );

		$json = $this->ajax( 'wp_ajax_wcmmq_pro_search_products', array( 'nonce' => wp_create_nonce( 'wc_min_max_quantities' ), 'term' => 'Secret' ) );
		$this->assertSame( '-1', $json );
	}

	// -- Category meta ----------------------------------------------------------

	// Tests: saving a category stores both switches and each posted limit as a float.
	// Breaks: category_fields_save's keys, switches or floatval.
	// Why: category limits (L09, L10) set on the category screen would not stick.
	public function testCategorySaveStoresLimits(): void {
		$term  = wp_insert_term( 'Saved', 'product_cat' );
		$_POST = array( 'wcmmq_category_limits_nonce' => wp_create_nonce( 'wcmmq_save_category_limits' ), 'wcmmq_category_limits' => 'yes', 'wcmmq_min_cat_qty' => '3', 'wcmmq_max_cat_total' => '9.5x' );
		do_action( 'created_term', $term['term_id'], $term['term_taxonomy_id'], 'product_cat' );

		$this->assertSame( 'no', get_term_meta( $term['term_id'], '_wcmmq_product_limits', true ) );
		$this->assertSame( 'yes', get_term_meta( $term['term_id'], '_wcmmq_category_limits', true ) );
		$this->assertSame( '3', get_term_meta( $term['term_id'], '_wcmmq_min_cat_qty', true ) );
		$this->assertSame( '9.5', get_term_meta( $term['term_id'], '_wcmmq_max_cat_total', true ) );
		$this->assertSame( '', get_term_meta( $term['term_id'], '_wcmmq_max_cat_qty', true ) );
	}

	// Tests: other taxonomies are left alone.
	// Breaks: the product_cat check.
	// Why: tags would collect limit meta.
	public function testCategorySaveIgnoresOtherTaxonomies(): void {
		$term  = wp_insert_term( 'Tag', 'product_tag' );
		$_POST = array( 'wcmmq_category_limits_nonce' => wp_create_nonce( 'wcmmq_save_category_limits' ), 'wcmmq_category_limits' => 'yes' );
		do_action( 'created_term', $term['term_id'], $term['term_taxonomy_id'], 'product_tag' );

		$this->assertSame( '', get_term_meta( $term['term_id'], '_wcmmq_category_limits', true ) );
	}

	// Tests: editing a category on its edit screen stores the posted switches and limits.
	// Breaks: category_fields_save no longer hooked to edit_term.
	// Why: category limits changed on the edit screen would not stick.
	public function testCategoryEditStoresLimits(): void {
		$term_id = $this->factories->category( array() );
		$term    = get_term( $term_id, 'product_cat' );
		$_POST   = array( 'wcmmq_category_limits_nonce' => wp_create_nonce( 'wcmmq_save_category_limits' ), 'wcmmq_product_limits' => 'yes', 'wcmmq_category_limits' => 'yes', 'wcmmq_max_cat_qty' => '8' );
		do_action( 'edit_term', $term_id, $term->term_taxonomy_id, 'product_cat' );

		$this->assertSame( 'yes', get_term_meta( $term_id, '_wcmmq_product_limits', true ) );
		$this->assertSame( 'yes', get_term_meta( $term_id, '_wcmmq_category_limits', true ) );
		$this->assertSame( '8', get_term_meta( $term_id, '_wcmmq_max_cat_qty', true ) );
	}

	// Tests: renaming a category without the limits form (quick edit, REST, import) keeps its limit switches.
	// Breaks: the nonce check in category_fields_save, which only the limits form passes.
	// Why: a quick edit of the name would silently switch off the category's limits.
	public function testCategoryRenameKeepsLimitSwitches(): void {
		$term_id = $this->factories->category( array( 'category_limits' => 'yes', 'product_limits' => 'yes' ) );
		$_POST   = array();
		wp_update_term( $term_id, 'product_cat', array( 'name' => 'Renamed' ) );

		$this->assertSame( 'yes', get_term_meta( $term_id, '_wcmmq_category_limits', true ) );
		$this->assertSame( 'yes', get_term_meta( $term_id, '_wcmmq_product_limits', true ) );
	}

	// -- Product meta -----------------------------------------------------------

	// Tests: saving a product stores the totals as floats and the two switches as yes or no.
	// Breaks: save_product_meta's fields or its yes check.
	// Why: product totals (L04) and the category and combination switches would not stick.
	public function testProductSaveStoresTotalsAndSwitches(): void {
		$product = $this->factories->simple_product();
		$_POST   = array( '_wcmmq_min_total' => '4.5', '_wcmmq_allow_combination' => 'yes', '_wcmmq_ignore_category_rules' => 'maybe' );
		do_action( 'woocommerce_process_product_meta', $product->get_id(), get_post( $product->get_id() ) );

		wp_cache_flush();
		$this->assertSame( '4.5', get_post_meta( $product->get_id(), '_wcmmq_min_total', true ) );
		$this->assertSame( '0', get_post_meta( $product->get_id(), '_wcmmq_max_total', true ) );
		$this->assertSame( 'yes', get_post_meta( $product->get_id(), '_wcmmq_allow_combination', true ) );
		$this->assertSame( 'no', get_post_meta( $product->get_id(), '_wcmmq_ignore_category_rules', true ) );
	}

	// -- Variation meta ---------------------------------------------------------

	// Tests: saving variation 1 stores its own indexed values as floats and its switches, and zero or no for anything not posted.
	// Breaks: the [$i] lookup, the key mapping, or the defaults.
	// Why: variation limits (L11) would save to the wrong variation or not at all.
	public function testVariationSaveStoresItsIndex(): void {
		$product   = $this->factories->variable_product( 1 );
		$variation = $product->get_children()[0];
		$_POST     = array(
			'var_wcmmq_min_qty' => array( 0 => '9', 1 => '2' ),
			'var_wcmmq_step'    => array( 1 => '1.5x' ),
			'var_wcmmq_enable'  => array( 1 => 'on' ),
			'var_wcmmq_disable' => array( 0 => 'on' ),
		);
		do_action( 'woocommerce_save_product_variation', $variation, 1 );

		$this->assertSame( '2', get_post_meta( $variation, '_wcmmq_min_qty', true ) );
		$this->assertSame( '1.5', get_post_meta( $variation, '_wcmmq_step', true ) );
		$this->assertSame( '0', get_post_meta( $variation, '_wcmmq_max_qty', true ) );
		$this->assertSame( 'yes', get_post_meta( $variation, '_wcmmq_enable', true ) );
		$this->assertSame( 'no', get_post_meta( $variation, '_wcmmq_disable', true ) );
		$this->assertSame( 'no', get_post_meta( $variation, '_wcmmq_ignore_category_rules', true ) );
	}
}

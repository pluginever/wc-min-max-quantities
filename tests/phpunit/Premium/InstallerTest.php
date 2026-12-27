<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium;

use PluginEver\MinMaxQuantitiesPro\Installer;

/**
 * Tests for install and the 1.0.5 data upgrade.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium
 */
class InstallerTest extends TestCase {

	/**
	 * Seed the settings, post meta and term meta a 1.0.4 site stored.
	 *
	 * @return array{0:int,1:int} Product ID and term ID.
	 */
	protected function seed_1_0_4(): array {
		update_option(
			'wc_min_max_quantities_settings',
			array(
				'general_min_product_total'         => '5',
				'general_enable_frontend_editor'    => 'yes',
				'translations_min_product_quantity' => 'Buy at least {min_product_quantity} of {product_name}',
				'translations_max_order_amount'     => 'Spend under {max_order_amount}',
			)
		);
		$product_id = $this->factories->simple_product()->get_id();
		update_post_meta( $product_id, '_wc_min_max_quantities_min_qty', '3' );
		update_post_meta( $product_id, '_wc_min_max_quantities_override', 'yes' );
		update_post_meta( $product_id, '_wc_min_max_quantities_excluded', 'no' );
		$term_id = $this->factories->category();
		update_term_meta( $term_id, '_wc_min_max_quantities_min_total', '2' );
		update_term_meta( $term_id, '_wc_min_max_quantities_max_qty_total', '90' );

		return array( $product_id, $term_id );
	}

	/**
	 * Assert the 1.0.4 seed was moved to the current keys.
	 *
	 * @param int $product_id Product ID.
	 * @param int $term_id    Term ID.
	 * @return void
	 */
	protected function assert_upgraded( int $product_id, int $term_id ): void {
		wp_cache_flush();
		$this->assertSame( '5', get_option( 'wcmmq_min_total' ) );
		$this->assertSame( 'yes', get_option( 'wcmmq_enable_multivendor' ) );
		$this->assertSame( 'Buy at least {min_qty} of {product_name}', get_option( 'wcmmq_min_qty_message' ) );
		$this->assertSame( 'Spend under {max_cart_total}', get_option( 'wcmmq_max_cart_total_message' ) );
		$this->assertSame( '3', get_post_meta( $product_id, '_wcmmq_min_qty', true ) );
		$this->assertSame( 'yes', get_post_meta( $product_id, '_wcmmq_enable', true ) );
		$this->assertSame( 'no', get_post_meta( $product_id, '_wcmmq_disable', true ) );
		$this->assertSame( '', get_post_meta( $product_id, '_wc_min_max_quantities_min_qty', true ) );
		$this->assertSame( '2', get_term_meta( $term_id, '_wcmmq_min_cat_qty', true ) );
		$this->assertSame( '90', get_term_meta( $term_id, '_wcmmq_max_total', true ) );
		$this->assertSame( '', get_term_meta( $term_id, '_wc_min_max_quantities_min_total', true ) );
	}

	// Tests: install moves the old dashed licence key option to the new name and records the current version on a new site.
	// Breaks: the option rename or the db version write.
	// Why: a store upgrading from the old key name would lose its licence and Pro would stop booting.
	public function testInstallMovesLegacyLicenceKeyAndSetsVersion(): void {
		update_option( 'wc-min-max-quantities-pro-license-key', 'ABC-123' );
		delete_option( 'wcmmqpro_db_version' );

		$this->installer()->install();

		$this->assertSame( 'ABC-123', get_option( 'wc_min_max_quantities_pro_license_key' ) );
		$this->assertFalse( get_option( 'wc-min-max-quantities-pro-license-key' ) );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: install on a site that already has a version leaves it for the updates to move.
	// Breaks: install writing the current version over the stored one.
	// Why: the updates read the stored version; stamped first, no update ever runs.
	public function testInstallKeepsTheVersionOfAnExistingSite(): void {
		$this->set_db_version( '1.0.4' );

		$this->installer()->install();

		$this->assertSame( '1.0.4', $this->db_version() );
	}

	// Tests: update_1_0_5 renames the 1.0.4 settings, placeholders, product meta and category meta.
	// Breaks: an entry in the option, placeholder, post meta or term meta maps.
	// Why: limits and messages a 1.0.4 store saved would vanish on upgrade.
	public function testUpdate105MapsLegacyData(): void {
		list( $product_id, $term_id ) = $this->seed_1_0_4();

		$this->installer()->update_1_0_5();

		$this->assert_upgraded( $product_id, $term_id );
	}

	// Tests: a site on 1.0.4 that loads 1.3.2 gets its data upgraded by the init check.
	// Breaks: check_update not reaching update_1_0_5.
	// Why: the upgrade path is the only caller of update_1_0_5; if it never runs, a 1.0.4 store loses its limits.
	public function testCheckUpdateFrom104RunsTheUpgrade(): void {
		list( $product_id, $term_id ) = $this->seed_1_0_4();
		$this->set_db_version( '1.0.4' );

		$this->installer()->check_update();

		wp_cache_flush();
		$this->assert_upgraded( $product_id, $term_id );
	}

	// Tests: init runs the version check, so a site on an older version gets the current version stamped.
	// Breaks: check_update no longer hooked to init.
	// Why: no install or upgrade would run after a plugin update.
	public function testInitRunsTheVersionCheck(): void {
		$this->set_db_version( '1.0.0' );
		remove_all_actions( 'init' );
		$this->boot_pro();

		do_action( 'init' );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: installing Pro leaves free's stored version alone.
	// Breaks: the installer writing through $this->app->options, which belongs to free.
	// Why: free would run its old updates again on every Pro activation.
	public function testInstallLeavesTheFreeVersionAlone(): void {
		update_option( 'wcmmq_db_version', '2.4.6' );

		$this->installer()->install();

		$this->assertSame( '2.4.6', get_option( 'wcmmq_db_version' ) );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// -- 1.4.0: role limits to rules ------------------------------------------

	/**
	 * Saved rules, lowest priority first, without their ids.
	 *
	 * @return array
	 */
	protected function saved_rules(): array {
		$rules = array();
		foreach ( get_posts( array( 'post_type' => 'wcmmq_rule', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $post ) {
			$rule = $this->stored_rule( $post->ID );
			unset( $rule['id'] );
			$rule['conditions']['rules'] = array_map(
				static function ( $row ) {
					unset( $row['id'] );
					return $row;
				},
				$rule['conditions']['rules']
			);
			$rules[] = $rule;
		}

		return $rules;
	}

	// Tests: a store-wide role becomes one active rule on the role, carrying every saved value and the override; a disabled role is not converted; the option is kept.
	// Breaks: a value missing from the converted actions, the override left off, or the option deleted.
	// Why: role customers must get the same cart after the update, and the old option is the way back.
	public function testUpdate140ConvertsAStoreWideRole(): void {
		$saved = array(
			'wholesale_buyer' => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'store_wide', 'min_qty' => '12', 'max_qty' => '', 'step' => '6', 'min_total' => '49.5', 'min_cart_qty' => '24', 'max_cart_total' => '899.99', 'allow_combination' => 'yes', 'ignore_cat_limits' => 'yes' ) ),
			'shop_manager'    => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'no', 'min_qty' => '3' ) ),
		);
		update_option( 'wcmmq_role_limits', $saved );

		$this->installer()->update_1_4_0();

		$this->assertSame(
			array(
				array(
					'name'       => 'wholesale_buyer',
					'status'     => 'active',
					'priority'   => 1,
					'conditions' => array( 'match' => 'all', 'rules' => array( array( 'field' => 'user_role', 'operator' => 'includes', 'value' => array( 'wholesale_buyer' ) ) ) ),
					'actions'    => array(
						array( 'action' => 'min_quantity', 'value' => 12 ),
						array( 'action' => 'max_quantity', 'value' => 0 ),
						array( 'action' => 'step', 'value' => 6 ),
						array( 'action' => 'min_total', 'value' => 49.5 ),
						array( 'action' => 'max_total', 'value' => 0.0 ),
						array( 'action' => 'min_order_quantity', 'value' => 24 ),
						array( 'action' => 'max_order_quantity', 'value' => 0 ),
						array( 'action' => 'min_order_total', 'value' => 0.0 ),
						array( 'action' => 'max_order_total', 'value' => 899.99 ),
						array( 'action' => 'override_product_limits', 'value' => true ),
						array( 'action' => 'combine_variations', 'value' => true ),
						array( 'action' => 'ignore_category_limits', 'value' => true ),
					),
				),
			),
			$this->saved_rules()
		);
		$this->assertSame( $saved, get_option( 'wcmmq_role_limits' ) );
	}

	// Tests: a role limited to products becomes a rule for the role and those products, then a rule for the role alone that clears the limits.
	// Breaks: the second rule missing, or the two in the wrong order.
	// Why: today a product outside the role's list has no limits at all for that role; without the second rule it would fall to the product or global limits.
	public function testUpdate140ConvertsAProductRoleToTwoRules(): void {
		update_option( 'wcmmq_role_limits', array( 'customer' => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'products', 'product_ids' => array( 5, 9 ), 'min_qty' => '7' ) ) ) );

		$this->installer()->update_1_4_0();

		$rules = $this->saved_rules();
		$this->assertCount( 2, $rules );
		$this->assertSame( array( 'match' => 'all', 'rules' => array( array( 'field' => 'user_role', 'operator' => 'includes', 'value' => array( 'customer' ) ), array( 'field' => 'product', 'operator' => 'includes', 'value' => array( '5', '9' ), 'scope' => 'any' ) ) ), $rules[0]['conditions'] );
		$this->assertSame( array( 'action' => 'min_quantity', 'value' => 7 ), $rules[0]['actions'][0] );
		$this->assertSame( array( 'match' => 'all', 'rules' => array( array( 'field' => 'user_role', 'operator' => 'includes', 'value' => array( 'customer' ) ) ) ), $rules[1]['conditions'] );
		$this->assertSame( array( 'action' => 'min_quantity', 'value' => 0 ), $rules[1]['actions'][0] );
		$this->assertLessThan( $rules[1]['priority'], $rules[0]['priority'] );
	}

	// Tests: a customer whose first saved role is disabled keeps no role limits after conversion, even with an enabled later role.
	// Breaks: the converted rules of a later role not excluding the roles saved before it.
	// Why: before 1.4.0 the first saved role a customer had decided, enabled or not; the update must not change their cart.
	public function testUpdate140KeepsTheFirstSavedRoleDeciding(): void {
		add_role( 'wholesale', 'Wholesale' );
		update_option(
			'wcmmq_role_limits',
			array(
				'wholesale' => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'no' ) ),
				'customer'  => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'store_wide', 'min_qty' => '7' ) ),
			)
		);
		$product = $this->factories->simple_product();

		$this->installer()->update_1_4_0();

		$this->factories->sign_in( 'customer' );
		$this->assertSame( 7, $this->limits( $product->get_id() )['min_qty'] );

		$this->factories->sign_in( 'customer' );
		wp_get_current_user()->add_role( 'wholesale' );
		$this->assertSame( 0, $this->limits( $product->get_id() )['min_qty'] );
	}

	// Tests: running the 1.4.0 update twice converts each role once.
	// Breaks: the converted-role check before inserting.
	// Why: an update that runs again (a retry, a restored backup) would duplicate every role rule.
	public function testUpdate140RunsOnce(): void {
		update_option( 'wcmmq_role_limits', array( 'customer' => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'store_wide', 'min_qty' => '7' ) ) ) );

		$this->installer()->update_1_4_0();
		$this->installer()->update_1_4_0();

		$this->assertCount( 1, $this->saved_rules() );
	}

	// Tests: a site on 1.3.2 that loads 1.4.0 has its role limits converted by the init check.
	// Breaks: update_1_4_0 missing from the updates list.
	// Why: the conversion would never run on a real update.
	public function testCheckUpdateFrom132ConvertsRoles(): void {
		update_option( 'wcmmq_role_limits', array( 'customer' => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'store_wide', 'min_qty' => '7' ) ) ) );
		$this->set_db_version( '1.3.2' );

		$this->installer()->check_update();

		$this->assertCount( 1, $this->saved_rules() );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: a store on Pro 1.1.7, which kept its version under another option, still gives a role its limits after the update.
	// Breaks: install stamping the current version without reading the option used up to 1.1.7.
	// Why: no update would run, and wholesale customers would lose their limits with no message.
	public function testAStoreOn117KeepsItsRoleLimits(): void {
		update_option( 'wcmmq_role_limits', array( 'customer' => array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'store_wide', 'min_qty' => '7' ) ) ) );
		delete_option( 'wcmmqpro_db_version' );
		update_option( 'wc_min_max_quantities_pro_version', '1.1.7' );
		$product = $this->factories->simple_product();

		$this->installer()->check_update();

		$this->factories->sign_in( 'customer' );
		$this->assertSame( 7, $this->limits( $product->get_id() )['min_qty'] );
		$this->assertSame( $this->plugin_version(), $this->db_version() );
	}

	// Tests: Pro's updates wait until free has moved every product, so a price limit from the oldest releases reaches the current key.
	// Breaks: Pro updating before free on init, or while free still has product batches left.
	// Why: free writes the keys Pro's update reads; run first, Pro finds nothing and the limits are lost.
	public function testProUpdatesWaitForTheFreeUpdates(): void {
		$product_id = $this->factories->simple_product()->get_id();
		update_post_meta( $product_id, '_minmax_product_min_price', '40' );
		update_option( 'wcmmq_db_version', '1.0.8' );
		$this->set_db_version( '1.0.1' );
		remove_all_actions( 'init' );
		wc_min_max_quantities()->boot( array( \PluginEver\MinMaxQuantities\Installer::class ) );
		$this->boot_pro();

		do_action( 'init' );
		$this->assertSame( '1.0.1', $this->db_version() );

		for ( $i = 0; $i < 20 && $this->plugin_version() !== $this->db_version(); $i++ ) {
			do_action( 'init' );
		}

		wp_cache_flush();
		$this->assertSame( $this->plugin_version(), $this->db_version() );
		$this->assertSame( '40', get_post_meta( $product_id, '_wcmmq_min_total', true ) );
	}

	// Tests: a site already on the current version is left alone by the init check.
	// Breaks: the version_compare guard in check_update.
	// Why: install would rerun on every request and reset the activation transients.
	public function testCheckUpdateOnCurrentVersionDoesNothing(): void {
		$this->set_db_version( $this->plugin_version() );
		update_option( 'wc-min-max-quantities-pro-license-key', 'ABC-123' );

		$this->installer()->check_update();

		$this->assertSame( 'ABC-123', get_option( 'wc-min-max-quantities-pro-license-key' ) );
	}
}

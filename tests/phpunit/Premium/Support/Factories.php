<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Premium\Support;

/**
 * Product factories.
 *
 * @since   1.3.2
 * @package PluginEver\MinMaxQuantities\Tests\Premium\Support
 */
class Factories {

	/**
	 * Create a saved simple product.
	 *
	 * @since 1.3.2
	 * @param array $args Setter values keyed by property, such as regular_price.
	 * @return \WC_Product_Simple
	 */
	public function simple_product( array $args = array() ): \WC_Product_Simple {
		$product = new \WC_Product_Simple();
		$product->set_props(
			wp_parse_args(
				$args,
				array(
					'name'          => 'Simple product',
					'regular_price' => '10',
					'status'        => 'publish',
				)
			)
		);
		$product->save();

		return $product;
	}

	/**
	 * Create a saved variable product with the given number of variations.
	 *
	 * @since 1.3.2
	 * @param int   $variations Number of variations.
	 * @param array $args       Setter values keyed by property for the parent.
	 * @return \WC_Product_Variable
	 */
	public function variable_product( int $variations = 2, array $args = array() ): \WC_Product_Variable {
		$attribute = new \WC_Product_Attribute();
		$attribute->set_name( 'Size' );
		$attribute->set_options( array_map( 'strval', range( 1, $variations ) ) );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$product = new \WC_Product_Variable();
		$product->set_props( wp_parse_args( $args, array( 'name' => 'Variable product', 'status' => 'publish' ) ) );
		$product->set_attributes( array( $attribute ) );
		$product->save();

		for ( $i = 1; $i <= $variations; $i++ ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $product->get_id() );
			$variation->set_attributes( array( 'size' => (string) $i ) );
			$variation->set_regular_price( (string) ( 10 * $i ) );
			$variation->save();
		}

		return wc_get_product( $product->get_id() );
	}

	/**
	 * Create a product category with Pro's term meta.
	 *
	 * @since 1.3.2
	 * @param array $meta Term meta keyed without the _wcmmq_ prefix, such as min_cat_qty.
	 * @return int Term ID.
	 */
	public function category( array $meta = array() ): int {
		$term = wp_insert_term( 'Category ' . wp_generate_password( 6, false ), 'product_cat' );
		if ( is_wp_error( $term ) ) {
			throw new \RuntimeException( $term->get_error_message() );
		}
		foreach ( $meta as $key => $value ) {
			update_term_meta( $term['term_id'], '_wcmmq_' . $key, $value );
		}

		return (int) $term['term_id'];
	}

	/**
	 * Sign in a new user with the given role.
	 *
	 * @since 1.3.2
	 * @param string $role Role.
	 * @return int User ID.
	 */
	public function sign_in( string $role = 'customer' ): int {
		$user_id = wp_insert_user(
			array(
				'user_login' => 'user_' . wp_generate_password( 8, false ),
				'user_pass'  => 'password',
				'role'       => $role,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			throw new \RuntimeException( $user_id->get_error_message() );
		}
		wp_set_current_user( $user_id );
		WC()->customer = new \WC_Customer( $user_id, true );

		return $user_id;
	}

	/**
	 * Store role limits as the roles tab saved them, then convert them to rules as the 1.4.0 update does.
	 *
	 * @since 1.3.2
	 * @param string $role   Role.
	 * @param array  $limits Limits merged over the defaults, enabled store wide.
	 * @return void
	 */
	public function role_limits( string $role, array $limits ): void {
		$all          = get_option( 'wcmmq_role_limits', array() );
		$all[ $role ] = wp_parse_args( $limits, array_merge( wcmmq_pro_get_default_role_limits(), array( 'enable_limits' => 'yes', 'limit_type' => 'store_wide' ) ) );
		update_option( 'wcmmq_role_limits', $all );

		foreach ( get_posts( array( 'post_type' => 'wcmmq_rule', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
			wp_delete_post( $id, true );
		}
		wc_min_max_quantities()->make( \PluginEver\MinMaxQuantitiesPro\Installer::class )->update_1_4_0();
	}

	/**
	 * Save a rule.
	 *
	 * @since 1.4.0
	 * @param array $data Rule: name, status, priority, conditions, actions.
	 * @return int Rule ID.
	 */
	public function rule( array $data ): int {
		$rule = wc_min_max_quantities()->rules->sanitize( $data + array( 'name' => 'Rule ' . wp_generate_password( 6, false ) ) );
		$id   = wp_insert_post(
			array(
				'post_type'   => 'wcmmq_rule',
				'post_title'  => $rule['name'],
				'post_status' => $rule['enabled'] ? 'publish' : 'draft',
				'menu_order'  => $data['priority'] ?? 10,
				'meta_input'  => array(
					'_wcmmq_conditions' => $rule['conditions'],
					'_wcmmq_actions'    => $rule['actions'],
				),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new \RuntimeException( $id->get_error_message() );
		}

		return $id;
	}
}

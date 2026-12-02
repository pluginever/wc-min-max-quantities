<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Support;

/**
 * Product factories.
 *
 * @since   2.4.4
 * @package PluginEver\MinMaxQuantities\Tests\Support
 */
class Factories {

	/**
	 * Create a saved simple product.
	 *
	 * @since 2.4.4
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
	 * @since 2.4.4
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
	 * Create a saved grouped product holding the given children.
	 *
	 * @since 2.4.4
	 * @param array<int, int> $children Child product IDs.
	 * @return \WC_Product_Grouped
	 */
	public function grouped_product( array $children ): \WC_Product_Grouped {
		$product = new \WC_Product_Grouped();
		$product->set_props( array( 'name' => 'Grouped product', 'status' => 'publish', 'children' => $children ) );
		$product->save();

		return $product;
	}

	/**
	 * Create a product category.
	 *
	 * @since 2.4.4
	 * @param string $name   Category name.
	 * @param int    $parent Parent term ID.
	 * @return int Term ID.
	 */
	public function category( string $name = 'Category', int $parent = 0 ): int {
		$term = wp_insert_term( $name . ' ' . wp_generate_password( 6, false ), 'product_cat', array( 'parent' => $parent ) );
		if ( is_wp_error( $term ) ) {
			throw new \RuntimeException( $term->get_error_message() );
		}

		return (int) $term['term_id'];
	}
}

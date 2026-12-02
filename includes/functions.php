<?php

defined( 'ABSPATH' ) || exit(); // Exit if accessed directly.

/**
 * Check if the product is excluded from min/max quantity.
 *
 * @since      1.0.0
 * @deprecated 2.5.0 Use wc_min_max_quantities()->limits->is_excluded().
 * @param int $product_id   Product ID.
 * @param int $variation_id Variation ID.
 * @return bool
 */
function wcmmq_is_product_excluded( $product_id, $variation_id = 0 ) {
	return wc_min_max_quantities()->limits->is_excluded( (int) $product_id, (int) $variation_id );
}

/**
 * Get product level limits.
 *
 * @since      1.0.0
 * @deprecated 2.5.0 Use wc_min_max_quantities()->limits->get_product_limits().
 * @param int $product_id   Product ID.
 * @param int $variation_id Variation ID.
 * @return array
 */
function wcmmq_get_product_limits( $product_id, $variation_id = 0 ) {
	return wc_min_max_quantities()->limits->get_product_limits( (int) $product_id, (int) $variation_id );
}

/**
 * Get cart level limits.
 *
 * @since      1.0.0
 * @deprecated 2.5.0 Use wc_min_max_quantities()->limits->get_cart_limits().
 * @return array
 */
function wcmmq_get_cart_limits() {
	return wc_min_max_quantities()->limits->get_cart_limits();
}

/**
 * Get product categories.
 *
 * @param int $product_id Product id.
 *
 * @return array
 */
function wcmmq_get_product_categories( $product_id ) {
	$category_ids = wp_cache_get( "wcmmq-{$product_id}-categories", 'wc-min-max-quantities' );
	if ( false === $category_ids ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}
		$category_ids      = $product->get_category_ids();
		$parent_categories = array();
		$child_categories  = array();

		foreach ( $category_ids as $category_id ) {
			$category = get_term( $category_id );
			if ( empty( $category->parent ) ) {
				$parent_categories[] = $category_id;
			} else {
				$child_categories[] = $category_id;
			}
		}

		$category_ids = array_merge( $child_categories, $parent_categories );
		wp_cache_add( "wcmmq-{$product_id}-categories", $category_ids, 'wc-min-max-quantities' );
	}

	return $category_ids;
}

/**
 * Return cart quantity for specified product.
 *
 * @param integer $product_id The product ID.
 * @param boolean $is_variation Check if is a variation.
 *
 * @since  1.0.0
 * @return int
 */
function wcmmq_get_cart_quantity( $product_id, $is_variation = false ) {
	$items = WC()->cart->get_cart();
	$qty   = 0;

	foreach ( $items as $item_id => $item ) {

		if ( $is_variation && (int) $item['variation_id'] === (int) $product_id ) {
			return $item['quantity'];
		}

		if ( (int) $item['product_id'] === (int) $product_id ) {
			$qty += $item['quantity'];
		}
	}

	return $qty;
}

/**
 * Get cart total.
 *
 * @param integer $product_id The product ID.
 * @param boolean $is_variation Check if is a variation.
 *
 * @since  1.0.0
 * @return int
 */
function wcmmq_get_cart_total( $product_id, $is_variation = false ) {
	// Get the cart total for the product.
	$items = WC()->cart->get_cart();
	$total = 0;

	foreach ( $items as $item_id => $item ) {
		if ( $is_variation && (int) $item['variation_id'] === (int) $product_id ) {
			return $item['line_total'];
		}

		if ( (int) $item['product_id'] === (int) $product_id ) {
			$total += $item['line_total'];
		}
	}

	return $total;
}

/**
 * Check if the product supports min/max allow combination.
 *
 * @since      1.0.0
 * @deprecated 2.5.0 Use wc_min_max_quantities()->limits->is_allow_combination().
 * @param int $product_id Product ID.
 * @return bool
 */
function wcmmq_is_allow_combination( $product_id ) {
	return wc_min_max_quantities()->limits->is_allow_combination( (int) $product_id );
}

/**
 * Add a notice to the cart.
 *
 * @param string $message The message to display.
 * @param string $type The type of notice.
 *
 * @since 1.0.0
 * @return void
 */
function wcmmq_add_cart_notice( $message, $type = 'error' ) {
	if ( ! empty( $message ) && ! wc_has_notice( $message, $type ) ) {
		wc_add_notice( $message, $type, array( 'source' => 'wcmmq' ) );
	}
}

if ( ! function_exists( 'wc_min_max_quantities_upgrade_url' ) ) {
	/**
	 * Build a UTM-tagged upgrade URL.
	 *
	 * @since 1.0.0
	 * @param string $campaign Placement identifier, used as the utm_campaign value.
	 * @param string $medium   Link medium, used as the utm_medium value.
	 * @return string Upgrade URL, or an empty string when no upgrade URL is configured.
	 */
	function wc_min_max_quantities_upgrade_url( string $campaign = 'upgrade', string $medium = 'link' ): string {
		$base = (string) wc_min_max_quantities()->upgrade_url;

		if ( '' === $base ) {
			return '';
		}

		return add_query_arg(
			array(
				'utm_source'   => 'wc-min-max-quantities',
				'utm_medium'   => $medium,
				'utm_campaign' => $campaign,
			),
			$base
		);
	}
}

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

<?php

defined( 'ABSPATH' ) || exit(); // Exit if accessed directly.

/**
 * Check if the product is excluded from min/max quantity.
 *
 * @since      1.0.0
 * @deprecated 3.0.0 Use wc_min_max_quantities()->limits->is_excluded().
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
 * @deprecated 3.0.0 Use wc_min_max_quantities()->limits->get_product_limits().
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
 * @deprecated 3.0.0 Use wc_min_max_quantities()->limits->get_cart_limits().
 * @return array
 */
function wcmmq_get_cart_limits() {
	return wc_min_max_quantities()->limits->get_cart_limits();
}

/**
 * Check if the product supports min/max allow combination.
 *
 * @since      1.0.0
 * @deprecated 3.0.0 Use wc_min_max_quantities()->limits->is_allow_combination().
 * @param int $product_id Product ID.
 * @return bool
 */
function wcmmq_is_allow_combination( $product_id ) {
	return wc_min_max_quantities()->limits->is_allow_combination( (int) $product_id );
}

/**
 * Get product categories.
 *
 * @since      1.0.0
 * @deprecated 3.0.0 Use wc_min_max_quantities()->limits->get_product_categories().
 * @param int $product_id Product ID.
 * @return array
 */
function wcmmq_get_product_categories( $product_id ) {
	return wc_min_max_quantities()->limits->get_product_categories( (int) $product_id );
}

/**
 * Add a notice to the cart.
 *
 * @since      1.0.0
 * @deprecated 3.0.0 Use wc_min_max_quantities()->make( PluginEver\MinMaxQuantities\Cart::class )->add_notice().
 * @param string $message The message to display.
 * @param string $type    The type of notice.
 * @return void
 */
function wcmmq_add_cart_notice( $message, $type = 'error' ) {
	wc_min_max_quantities()->make( \PluginEver\MinMaxQuantities\Cart::class )->add_notice( (string) $message, $type );
}

/**
 * Return cart quantity for specified product.
 *
 * @since      1.0.0
 * @deprecated 3.0.0 Nothing replaces it.
 * @param integer $product_id The product ID.
 * @param boolean $is_variation Check if is a variation.
 * @return int
 */
function wcmmq_get_cart_quantity( $product_id, $is_variation = false ) {
	$items = WC()->cart ? WC()->cart->get_cart() : array();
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
 * @since      1.0.0
 * @deprecated 3.0.0 Nothing replaces it.
 * @param integer $product_id The product ID.
 * @param boolean $is_variation Check if is a variation.
 * @return int
 */
function wcmmq_get_cart_total( $product_id, $is_variation = false ) {
	// Get the cart total for the product.
	$items = WC()->cart ? WC()->cart->get_cart() : array();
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

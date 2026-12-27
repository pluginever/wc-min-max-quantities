<?php

namespace PluginEver\MinMaxQuantities\Services;

use Automattic\WooCommerce\StoreApi\Utilities\QuantityLimits;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Answers which limits apply to a product and to the order.
 *
 * @since   3.0.0
 * @package PluginEver\MinMaxQuantities\Services
 */
class Limits {

	/**
	 * Object cache group, kept out of persistent caches by the plugin. Not the framework Cache service:
	 * that one persists, and limits are filtered per customer.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	const CACHE_GROUP = 'wc-min-max-quantities';

	/**
	 * Plugin instance.
	 *
	 * @since 3.0.0
	 * @var Plugin
	 */
	protected Plugin $app;

	/**
	 * Constructor.
	 *
	 * @since 3.0.0
	 * @param Plugin $app Plugin instance.
	 */
	public function __construct( Plugin $app ) {
		$this->app = $app;
	}

	/**
	 * Get the limits of a product: its own when it overrides the defaults, otherwise the global ones.
	 *
	 * @since 3.0.0
	 * @param int|string|null $product_id   Product ID, as a hook passes it.
	 * @param int|string|null $variation_id Variation ID, as a hook passes it.
	 * @return array<string, mixed> Limits: step, min_qty, max_qty, min_total, max_total and rule. Empty when a filter answers no limits.
	 */
	public function get_product_limits( $product_id, $variation_id = 0 ): array {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );
		$key          = "wcmmq-{$product_id}-{$variation_id}";
		$limits       = wp_cache_get( $key, self::CACHE_GROUP );

		if ( false !== $limits ) {
			return $limits;
		}

		$product = wc_get_product( $product_id );

		// The posts query of a shop page has loaded this meta already; the product object would query it again.
		if ( $product && 'yes' === get_post_meta( $product_id, '_wcmmq_enable', true ) ) {
			$limits = array(
				'step'    => wc_stock_amount( get_post_meta( $product_id, '_wcmmq_step', true ) ),
				'min_qty' => wc_stock_amount( get_post_meta( $product_id, '_wcmmq_min_qty', true ) ),
				'max_qty' => wc_stock_amount( get_post_meta( $product_id, '_wcmmq_max_qty', true ) ),
				'rule'    => 'product',
			);
		} else {
			// Until the settings are saved a product sells from 1 in steps of 1, except where the store sells less than 1.
			$default = 1 === wc_stock_amount( 1 ) ? 1 : 0;
			$limits  = array(
				'step'    => wc_stock_amount( $this->app->options->get( 'step', $default ) ),
				'min_qty' => wc_stock_amount( $this->app->options->get( 'min_qty', $default ) ),
				'max_qty' => wc_stock_amount( $this->app->options->get( 'max_qty', 0 ) ),
				'rule'    => 'global',
			);
		}

		$limits['min_total'] = 0;
		$limits['max_total'] = 0;

		/**
		 * Filters the limits of a product.
		 *
		 * @since 1.1.0
		 * @param array $limits       Limits: step, min_qty, max_qty, min_total, max_total and rule.
		 * @param int   $product_id   Product ID.
		 * @param int   $variation_id Variation ID.
		 */
		$limits = $this->app->apply_filters( 'product_limits', $limits, $product_id, $variation_id );
		$limits = is_array( $limits ) ? $limits : array();
		wp_cache_set( $key, $limits, self::CACHE_GROUP );

		return $limits;
	}

	/**
	 * Get the categories of a product, subcategories first.
	 *
	 * @since 3.0.0
	 * @param int $product_id Product ID.
	 * @return array<int, int> Category IDs.
	 */
	public function get_product_categories( int $product_id ): array {
		$key          = "wcmmq-{$product_id}-categories";
		$category_ids = wp_cache_get( $key, self::CACHE_GROUP );

		if ( false !== $category_ids ) {
			return $category_ids;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return array();
		}

		$parents  = array();
		$children = array();

		foreach ( $product->get_category_ids() as $category_id ) {
			$category = get_term( $category_id );

			if ( $category instanceof \WP_Term && $category->parent ) {
				$children[] = $category_id;
			} else {
				$parents[] = $category_id;
			}
		}

		$category_ids = array_merge( $children, $parents );
		wp_cache_set( $key, $category_ids, self::CACHE_GROUP );

		return $category_ids;
	}

	/**
	 * Get the order limits.
	 *
	 * @since 3.0.0
	 * @return array<string, mixed> Limits: min_qty, max_qty, min_total and max_total. Empty when a filter answers no limits.
	 */
	public function get_cart_limits(): array {
		/**
		 * Filters the order limits.
		 *
		 * @since 1.1.0
		 * @param array $limits Limits: min_qty, max_qty, min_total and max_total.
		 */
		$limits = $this->app->apply_filters(
			'cart_limits',
			array(
				'min_qty'   => wc_stock_amount( $this->app->options->get( 'min_cart_qty' ) ),
				'max_qty'   => wc_stock_amount( $this->app->options->get( 'max_cart_qty' ) ),
				'min_total' => (float) $this->app->options->get( 'min_cart_total' ),
				'max_total' => (float) $this->app->options->get( 'max_cart_total' ),
			)
		);
		$limits = is_array( $limits ) ? $limits : array();

		foreach ( array_intersect( array( 'min_total', 'max_total' ), array_keys( $limits ) ) as $key ) {
			$limits[ $key ] = round( (float) $limits[ $key ], wc_get_price_decimals() );
		}

		return $limits;
	}

	/**
	 * Whether a quantity is a multiple of a step, decimals included.
	 *
	 * @since 3.0.0
	 * @param int|float|string $quantity Quantity. A filter may answer an empty string.
	 * @param int|float|string $step     Step. Anything not above 0 is no step.
	 * @return bool True when it is a multiple.
	 */
	public function is_multiple_of( $quantity, $step ): bool {
		// WooCommerce hands a multiple back as it came, and moves anything else.
		return round( (float) $quantity, wc_get_rounding_precision() ) === (float) $this->round_to_step( $quantity, $step );
	}

	/**
	 * Round a quantity to a multiple of a step, the way WooCommerce does.
	 *
	 * @since 3.0.0
	 * @param int|float|string $quantity Quantity. A filter may answer an empty string.
	 * @param int|float|string $step     Step. Anything not above 0 is no step.
	 * @param string           $rounding Rounding: ceil, floor or round.
	 * @phpstan-param 'ceil'|'floor'|'round' $rounding
	 * @return int|float Quantity.
	 */
	public function round_to_step( $quantity, $step, string $rounding = 'round' ) {
		$quantity = (float) $quantity;
		$step     = (float) $step;

		// WooCommerce before 10.1 cuts the decimals off here.
		if ( ! function_exists( 'wc_is_stock_amount_integer' ) && ( floor( $quantity ) !== $quantity || floor( $step ) !== $step ) ) {
			return $step > 0 ? round( $rounding( round( $quantity / $step, 4 ) ) * $step, wc_get_rounding_precision() ) : $quantity;
		}

		return ( new QuantityLimits() )->limit_to_multiple( $quantity, $step, $rounding );
	}

	/**
	 * Format a quantity for a notice, with the decimals it has.
	 *
	 * @since 3.0.0
	 * @param int|float|string $quantity Quantity.
	 * @return string Formatted quantity.
	 */
	public function format_quantity( $quantity ): string {
		$parts = explode( '.', wc_format_decimal( $quantity, false, true ) );

		return number_format( (float) $quantity, strlen( $parts[1] ?? '' ) );
	}

	/**
	 * Whether a product, or the variation, is excluded from every limit.
	 *
	 * @since 3.0.0
	 * @param int|string|null $product_id   Product ID, as a hook passes it.
	 * @param int|string|null $variation_id Variation ID, as a hook passes it.
	 * @return bool True when excluded.
	 */
	public function is_excluded( $product_id, $variation_id = 0 ): bool {
		foreach ( array_filter( array( $variation_id, $product_id ) ) as $id ) {
			if ( 'yes' === get_post_meta( absint( $id ), '_wcmmq_disable', true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the quantities of a product's variations are added together.
	 *
	 * @since 3.0.0
	 * @param int|string|null $product_id Product ID, as a hook passes it.
	 * @return bool True when allowed.
	 */
	public function is_allow_combination( $product_id ): bool {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return false;
		}

		/**
		 * Filters whether the quantities of a product's variations are added together.
		 *
		 * @since 1.1.0
		 * @param bool $allow      Whether combination is allowed.
		 * @param int  $product_id Product ID.
		 */
		return (bool) $this->app->apply_filters( 'allow_combination', 'yes' === $product->get_meta( '_wcmmq_allow_combination' ), $product_id );
	}
}

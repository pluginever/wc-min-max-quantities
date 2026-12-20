<?php

namespace PluginEver\MinMaxQuantities\Services;

use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Answers which limits apply to a product and to the order.
 *
 * @since   2.5.0
 * @package PluginEver\MinMaxQuantities\Services
 */
class Limits {

	/**
	 * Object cache group, kept out of persistent caches by the plugin. Not the framework Cache service:
	 * that one persists, and limits are filtered per customer.
	 *
	 * @since 2.5.0
	 * @var string
	 */
	const CACHE_GROUP = 'wc-min-max-quantities';

	/**
	 * Plugin instance.
	 *
	 * @since 2.5.0
	 * @var Plugin
	 */
	protected Plugin $app;

	/**
	 * Constructor.
	 *
	 * @since 2.5.0
	 * @param Plugin $app Plugin instance.
	 */
	public function __construct( Plugin $app ) {
		$this->app = $app;
	}

	/**
	 * Get the limits of a product: its own when it overrides the defaults, otherwise the global ones.
	 *
	 * @since 2.5.0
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

		if ( $product && 'yes' === $product->get_meta( '_wcmmq_enable' ) ) {
			$limits = array(
				'step'    => (int) $product->get_meta( '_wcmmq_step' ),
				'min_qty' => (int) $product->get_meta( '_wcmmq_min_qty' ),
				'max_qty' => (int) $product->get_meta( '_wcmmq_max_qty' ),
				'rule'    => 'product',
			);
		} else {
			$limits = array(
				'step'    => (int) $this->app->options->get( 'step', 1 ),
				'min_qty' => (int) $this->app->options->get( 'min_qty', 1 ),
				'max_qty' => (int) $this->app->options->get( 'max_qty', 0 ),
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
	 * @since 2.5.0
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
	 * @since 2.5.0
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
				'min_qty'   => (int) $this->app->options->get( 'min_cart_qty' ),
				'max_qty'   => (int) $this->app->options->get( 'max_cart_qty' ),
				'min_total' => (int) $this->app->options->get( 'min_cart_total' ),
				'max_total' => (int) $this->app->options->get( 'max_cart_total' ),
			)
		);

		return is_array( $limits ) ? $limits : array();
	}

	/**
	 * Whether a product, or the variation, is excluded from every limit.
	 *
	 * @since 2.5.0
	 * @param int|string|null $product_id   Product ID, as a hook passes it.
	 * @param int|string|null $variation_id Variation ID, as a hook passes it.
	 * @return bool True when excluded.
	 */
	public function is_excluded( $product_id, $variation_id = 0 ): bool {
		foreach ( array_filter( array( $variation_id, $product_id ) ) as $id ) {
			$product = wc_get_product( $id );

			if ( $product && 'yes' === $product->get_meta( '_wcmmq_disable' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the quantities of a product's variations are added together.
	 *
	 * @since 2.5.0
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

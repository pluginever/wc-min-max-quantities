<?php

namespace PluginEver\MinMaxQuantities;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings.
 *
 * @since   2.5.0
 * @package PluginEver\MinMaxQuantities
 *
 * @extends B8\Settings<Plugin>
 */
class Settings extends B8\Settings {

	/**
	 * Define the plugin settings.
	 *
	 * @since 2.5.0
	 * @return array<string, mixed> Settings definition keyed by group.
	 */
	protected function define_settings(): array {
		return array(
			'general' => array(
				'title'  => __( 'General', 'wc-min-max-quantities' ),
				'fields' => array(
					'product_limits' => array(
						'type'        => 'section',
						'title'       => __( 'Product limits', 'wc-min-max-quantities' ),
						'description' => __( 'Apply to each product that has no limits of its own. Use 0 for no limit.', 'wc-min-max-quantities' ),
					),
					'min_qty'        => array(
						'type'     => 'number',
						'label'    => __( 'Minimum quantity', 'wc-min-max-quantities' ),
						'help'     => __( 'The fewest a customer can buy of one product.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'product_limits',
					),
					'max_qty'        => array(
						'type'     => 'number',
						'label'    => __( 'Maximum quantity', 'wc-min-max-quantities' ),
						'help'     => __( 'The most a customer can buy of one product.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'product_limits',
					),
					'step'           => array(
						'type'     => 'number',
						'label'    => __( 'Quantity step', 'wc-min-max-quantities' ),
						'help'     => __( 'Products sell in multiples of this number, such as 6 for packs of six.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'product_limits',
					),
					'cart_limits'    => array(
						'type'        => 'section',
						'title'       => __( 'Order limits', 'wc-min-max-quantities' ),
						'description' => __( 'Apply to everything in the cart together. Use 0 for no limit.', 'wc-min-max-quantities' ),
					),
					'min_cart_qty'   => array(
						'type'     => 'number',
						'label'    => __( 'Minimum items', 'wc-min-max-quantities' ),
						'help'     => __( 'The fewest items an order can have.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'cart_limits',
					),
					'max_cart_qty'   => array(
						'type'     => 'number',
						'label'    => __( 'Maximum items', 'wc-min-max-quantities' ),
						'help'     => __( 'The most items an order can have.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'cart_limits',
					),
					'min_cart_total' => array(
						'type'     => 'number',
						'label'    => __( 'Minimum amount', 'wc-min-max-quantities' ),
						'help'     => __( 'The least an order can come to, before discounts.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'step'     => 'any',
						'sanitize' => 'number',
						'section'  => 'cart_limits',
					),
					'max_cart_total' => array(
						'type'     => 'number',
						'label'    => __( 'Maximum amount', 'wc-min-max-quantities' ),
						'help'     => __( 'The most an order can come to, before discounts.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'step'     => 'any',
						'sanitize' => 'number',
						'section'  => 'cart_limits',
					),
				),
			),
		);
	}
}

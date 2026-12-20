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
		$blank = __( 'Leave it at 0 for no limit.', 'wc-min-max-quantities' );

		return array(
			'general'  => array(
				'title'       => __( 'General', 'wc-min-max-quantities' ),
				'description' => __( 'Limits for each product and for the whole cart.', 'wc-min-max-quantities' ),
				'icon'        => $this->app->assets_url( 'icons/general.svg' ),
				'parent'      => 'settings',
				'priority'    => 10,
				'fields'      => array(
					'product_limits' => array(
						'type'        => 'section',
						'title'       => __( 'Product Limits', 'wc-min-max-quantities' ),
						'description' => __( 'Set the minimum and maximum limits for products. Restrictions will be applied to every product individually.', 'wc-min-max-quantities' ),
					),
					'min_qty'        => array(
						'type'     => 'number',
						'label'    => __( 'Minimum quantity', 'wc-min-max-quantities' ),
						'help'     => __( 'Set minimum quantity for each product.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'product_limits',
					),
					'max_qty'        => array(
						'type'     => 'number',
						'label'    => __( 'Maximum quantity', 'wc-min-max-quantities' ),
						'help'     => __( 'Set maximum quantity for each product.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'product_limits',
					),
					'step'           => array(
						'type'     => 'number',
						'label'    => __( 'Quantity step', 'wc-min-max-quantities' ),
						'help'     => __( 'Each time the quantity is changed, it will be increased or decreased by this value.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'product_limits',
					),
					'cart_limits'    => array(
						'type'        => 'section',
						'title'       => __( 'Cart Limits', 'wc-min-max-quantities' ),
						'description' => __( 'Set the minimum and maximum limits for the order. Restrictions will be applied to the order total.', 'wc-min-max-quantities' ),
					),
					'min_cart_qty'   => array(
						'type'     => 'number',
						'label'    => __( 'Minimum quantity', 'wc-min-max-quantities' ),
						'help'     => __( 'Set minimum quantity for the order.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'tooltip'  => __( 'This will be calculated by adding the quantity of all products in the cart.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'cart_limits',
					),
					'max_cart_qty'   => array(
						'type'     => 'number',
						'label'    => __( 'Maximum quantity', 'wc-min-max-quantities' ),
						'help'     => __( 'Set maximum quantity for the order.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'tooltip'  => __( 'This will be calculated by adding the quantity of all products in the cart.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'sanitize' => 'absint',
						'section'  => 'cart_limits',
					),
					'min_cart_total' => array(
						'type'     => 'number',
						'label'    => __( 'Minimum total', 'wc-min-max-quantities' ),
						'help'     => __( 'Set minimum order total.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'tooltip'  => __( 'This will be calculated by adding the total of all products in the cart before any discounts have been applied.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'step'     => 'any',
						'sanitize' => 'number',
						'section'  => 'cart_limits',
					),
					'max_cart_total' => array(
						'type'     => 'number',
						'label'    => __( 'Maximum total', 'wc-min-max-quantities' ),
						'help'     => __( 'Set maximum order amount.', 'wc-min-max-quantities' ) . ' ' . $blank,
						'tooltip'  => __( 'This will be calculated by adding the total of all products in the cart before any discounts have been applied.', 'wc-min-max-quantities' ),
						'default'  => 0,
						'min'      => 0,
						'step'     => 'any',
						'sanitize' => 'number',
						'section'  => 'cart_limits',
					),
				),
			),
			'advanced' => array(
				'title'       => __( 'Advanced', 'wc-min-max-quantities' ),
				'description' => __( 'What happens to your data when the plugin is deleted.', 'wc-min-max-quantities' ),
				'icon'        => $this->app->assets_url( 'icons/advanced.svg' ),
				'parent'      => 'settings',
				'priority'    => 200,
				'fields'      => array(
					'data'        => array(
						'type'        => 'section',
						'title'       => __( 'Danger zone', 'wc-min-max-quantities' ),
						'description' => __( 'Removed data cannot be recovered.', 'wc-min-max-quantities' ),
						'intent'      => 'danger',
					),
					'delete_data' => array(
						'type'       => 'switch',
						'label'      => __( 'Uninstall', 'wc-min-max-quantities' ),
						'help'       => __( 'Deletes every limit and setting. Deactivating the plugin leaves everything in place.', 'wc-min-max-quantities' ),
						'default'    => 'no',
						'sanitize'   => 'yes_no',
						'section'    => 'data',
						'capability' => 'manage_options',
					),
				),
			),
		);
	}
}

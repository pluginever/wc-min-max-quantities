<?php

namespace PluginEver\MinMaxQuantities;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the blocks.
 *
 * @since   3.0.0
 * @package PluginEver\MinMaxQuantities
 *
 * @extends B8\Component<Plugin>
 */
class Blocks extends B8\Component {

	/**
	 * Payment feature no gateway supports.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	const PAYMENT_REQUIREMENT = 'wcmmq_limits_met';

	/**
	 * Whether the cart breaks a limit.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	protected bool $has_limit_error = false;

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_init', array( $this, 'register_payment_requirements' ) );
		add_action( 'woocommerce_check_cart_items', array( $this, 'read_limit_error' ), PHP_INT_MAX );
	}

	/**
	 * Register the payment requirements of the cart.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function register_payment_requirements(): void {
		woocommerce_store_api_register_payment_requirements(
			array( 'data_callback' => array( $this, 'get_payment_requirements' ) )
		);
	}

	/**
	 * Get the payment requirements of the cart.
	 *
	 * @since 3.0.0
	 * @return array<int, string> Features a gateway must support to be offered.
	 */
	public function get_payment_requirements(): array {
		return $this->has_limit_error ? array( self::PAYMENT_REQUIREMENT ) : array();
	}

	/**
	 * Read whether the cart breaks a limit from the notices.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function read_limit_error(): void {
		$sources = array_column( array_column( wc_get_notices( 'error' ), 'data' ), 'source' );

		$this->has_limit_error = in_array( 'wcmmq', $sources, true );
	}
}

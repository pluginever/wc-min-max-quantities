<?php

namespace PluginEver\MinMaxQuantities;

defined( 'ABSPATH' ) || exit;

/**
 * Class Cart
 *
 * @since   1.1.4
 * @package PluginEver\MinMaxQuantities
 *
 * @extends B8\Component<Plugin>
 */
class Cart extends B8\Component {

	/**
	 * Register hooks.
	 *
	 * @since 2.3.2
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_cart_has_errors', array( $this, 'output_errors' ) );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'add_to_cart_link' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_quantity', array( $this, 'set_loop_add_to_cart_quantity' ), 10, 3 );
		add_filter( 'woocommerce_quantity_input_args', array( $this, 'set_quantity_args' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'add_to_cart_validation' ), 20, 4 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart_items' ), 20 );
		add_filter( 'woocommerce_add_to_cart_product_id', array( $this, 'set_cart_quantity' ) );
		add_filter( 'woocommerce_get_availability', array( $this, 'maybe_show_backorder_message' ), 10, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'available_variation' ), 10, 3 );

		// wc-cart Block compatibility.
		add_filter( 'woocommerce_store_api_product_quantity_minimum', array( $this, 'filter_cart_item_quantity_minimum' ), 10, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'filter_cart_item_quantity_maximum' ), 10, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_multiple_of', array( $this, 'filter_cart_item_quantity_multiple_of' ), 10, 3 );
	}

	/**
	 * Filter the minimum value for cart items.
	 *
	 * @param int         $minimum The minimum value.
	 * @param \WC_Product $product Product instance.
	 * @param array|null  $cart_item The cart item if the product exists in the cart, or null.
	 *
	 * @since 1.1.4
	 * @return int The minimum of cart item quantity.
	 */
	public function filter_cart_item_quantity_minimum( $minimum, $product, $cart_item ) {
		return $this->get_cart_item_quantity_limit( $minimum, $cart_item, 'min_qty' );
	}

	/**
	 * Filter the maximum value for cart items.
	 *
	 * @param int         $maximum The maximum value.
	 * @param \WC_Product $product Product instance.
	 * @param array|null  $cart_item The cart item if the product exists in the cart, or null.
	 *
	 * @since 1.1.4
	 * @return int The maximum of cart item quantity.
	 */
	public function filter_cart_item_quantity_maximum( $maximum, $product, $cart_item ) {
		return $this->get_cart_item_quantity_limit( $maximum, $cart_item, 'max_qty' );
	}

	/**
	 * Filter the multiple of value for cart items.
	 *
	 * @param int         $multiple_of The multiple of value.
	 * @param \WC_Product $product Product instance.
	 * @param array|null  $cart_item The cart item if the product exists in the cart, or null.
	 *
	 * @since 1.1.4
	 * @return int The multiple of cart item quantity.
	 */
	public function filter_cart_item_quantity_multiple_of( $multiple_of, $product, $cart_item ) {
		return $this->get_cart_item_quantity_limit( $multiple_of, $cart_item, 'step' );
	}

	/**
	 * Get the quantity limit for cart item.
	 *
	 * @param int    $default_limit The default limit value.
	 * @param array  $cart_item The cart item.
	 * @param string $limit_key The limit key to check.
	 * @phpstan-param 'min_qty'|'max_qty'|'step' $limit_key
	 *
	 * @return int The quantity limit for the cart item.
	 */
	protected function get_cart_item_quantity_limit( $default_limit, $cart_item, $limit_key ) {
		if ( ! is_array( $cart_item ) ) {
			return $default_limit;
		}

		$product_id   = $cart_item['product_id'] ?? 0;
		$variation_id = $cart_item['variation_id'] ?? 0;

		if ( ! empty( $product_id ) && ! $this->app->limits->is_excluded( $product_id, $variation_id ) && ! $this->app->limits->is_allow_combination( $product_id ) ) {
			$limits = $this->app->limits->get_product_limits( $product_id, $variation_id );
			if ( ! empty( $limits[ $limit_key ] ) ) {
				return $limits[ $limit_key ];
			}
		}

		return $default_limit;
	}

	/**
	 * Add a notice to the cart, unless it is already there.
	 *
	 * @since 2.5.0
	 * @param string $message The message to display.
	 * @param string $type    The type of notice.
	 * @return void
	 */
	public function add_notice( string $message, string $type = 'error' ): void {
		if ( ! empty( $message ) && ! wc_has_notice( $message, $type ) ) {
			wc_add_notice( $message, $type, array( 'source' => 'wcmmq' ) );
		}
	}

	/**
	 * Output any plugin specific error messages
	 *
	 * We use this instead of wc_print_notices so we
	 * can remove any error notices that aren't from us.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function output_errors() {
		$notices  = wc_get_notices( 'error' );
		$messages = array();

		foreach ( $notices as $i => $notice ) {
			if ( isset( $notice['notice'] ) && isset( $notice['data']['source'] ) && 'wcmmq' === $notice['data']['source'] ) {
				$messages[] = $notice['notice'];
			} else {
				unset( $notice[ $i ] );
			}
		}

		if ( ! empty( $messages ) ) {
			ob_start();

			wc_get_template(
				'notices/error.php',
				array(
					'messages' => array_filter( $messages ),
					'notices'  => array_filter( $notices ),
				)
			);

			echo wc_kses_notice( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Add quantity property to add to cart button on shop loop for simple products.
	 *
	 * @param string      $html Add to cart link.
	 * @param \WC_Product $product Product object.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function add_to_cart_link( $html, $product ) {
		if ( 'variable' === $product->get_type() || $this->app->limits->is_excluded( $product->get_id() ) ) {
			return $html;
		}

		$limits = $this->app->limits->get_product_limits( $product->get_id() );

		if ( empty( $limits['min_qty'] ) && empty( $limits['step'] ) ) {
			return $html;
		}

		$quantity = $this->get_initial_quantity( 1, $limits );
		$html     = str_replace( '<a ', '<a data-quantity="' . esc_attr( $quantity ) . '" ', $html );

		if ( 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) ) {
			return $html;
		}

		// Add quantity param to URL for non-AJAX fallback.
		return preg_replace_callback(
			'/href="([^"]+)"/',
			function ( $matches ) use ( $quantity ) {
				return 'href="' . esc_url( add_query_arg( 'quantity', $quantity, $matches[1] ) ) . '"';
			},
			$html
		);
	}

	/**
	 * Adjust the add-to-cart quantity so it satisfies the product's minimum and step.
	 *
	 * This filter fires for every add-to-cart (loop buttons, single product form,
	 * AJAX and Store API requests), so quantities that already satisfy the limits
	 * must be left untouched, otherwise quantities explicitly chosen on the single
	 * product page would be overwritten with the minimum quantity.
	 *
	 * @param int|float $quantity     Default quantity.
	 * @param int       $product_id   Product ID.
	 * @param int       $variation_id Variation ID.
	 *
	 * @since 2.4.3
	 * @return int|float
	 */
	public function set_loop_add_to_cart_quantity( $quantity, $product_id, $variation_id = 0 ) {
		if ( $this->app->limits->is_excluded( $product_id, $variation_id ) || $this->app->limits->is_allow_combination( $product_id ) ) {
			return $quantity;
		}

		$limits  = $this->app->limits->get_product_limits( $product_id, $variation_id );
		$minimum = absint( $limits['min_qty'] ?? 0 );
		$step    = absint( $limits['step'] ?? 0 );

		// Round the quantity up to the nearest multiple of the step.
		if ( $step > 1 && 0 !== (int) $quantity % $step ) {
			$quantity = (int) ceil( (int) $quantity / $step ) * $step;
		}

		// Bump up to the minimum when the quantity is below it.
		if ( $minimum > $quantity ) {
			$quantity = $this->get_initial_quantity( $quantity, $limits );
		}

		return $quantity;
	}

	/**
	 * Get the smallest quantity that satisfies the product's minimum and step.
	 *
	 * @param int|float $default_quantity Quantity to use when no valid starting quantity is available.
	 * @param array     $limits           Product quantity limits.
	 *
	 * @since 2.4.3
	 * @return int|float
	 */
	private function get_initial_quantity( $default_quantity, $limits ) {
		$minimum = absint( $limits['min_qty'] ?? 0 );
		$step    = absint( $limits['step'] ?? 0 );
		$maximum = absint( $limits['max_qty'] ?? 0 );

		if ( $step > 0 ) {
			$minimum   = $minimum > 0 ? $minimum : $step;
			$remainder = $minimum % $step;

			if ( $remainder > 0 ) {
				$minimum += $step - $remainder;
			}
		}

		if ( $minimum < 1 || ( $maximum > 0 && $minimum > $maximum ) ) {
			return $default_quantity;
		}

		return $minimum;
	}

	/**
	 * Updates the quantity arguments.
	 *
	 * @param array       $data List of data to update.
	 * @param \WC_Product $product Product object.
	 *
	 * @return array
	 */
	public function set_quantity_args( $data, $product ) {
		$product_id   = $product->get_id();
		$variation_id = 0;

		if ( $product->is_type( 'variation' ) ) {
			$product_id   = $product->get_parent_id();
			$variation_id = $product->get_id();
		}

		if ( $this->app->limits->is_excluded( $product_id, $variation_id ) || $this->app->limits->is_allow_combination( $product_id ) ) {
			return $data;
		}

		$limits = $this->app->limits->get_product_limits( $product_id, $variation_id );
		if ( $limits['min_qty'] > 0 ) {

			if ( $product->managing_stock() && ! $product->backorders_allowed() && absint( $limits['min_qty'] ) > $product->get_stock_quantity() ) {
				$data['min_value'] = $product->get_stock_quantity();

			} else {
				$data['min_value'] = $limits['min_qty'];
			}
		}

		if ( $limits['max_qty'] > 0 ) {

			if ( $product->managing_stock() && $product->backorders_allowed() ) {
				$data['max_value'] = $limits['max_qty'];

			} elseif ( $product->managing_stock() && absint( $limits['max_qty'] ) > $product->get_stock_quantity() ) {
				$data['max_value'] = $product->get_stock_quantity();

			} else {
				$data['max_value'] = $limits['max_qty'];
			}
		}

		if ( $limits['step'] > 0 ) {
			$data['step'] = 1;
			// If both minimum and maximum quantity are set, make sure both are equally divisible by group of quantity.
			if ( ( empty( $limits['max_qty'] ) || absint( $limits['max_qty'] ) % absint( $limits['step'] ) === 0 ) && ( empty( $limits['min_qty'] ) || absint( $limits['min_qty'] ) % absint( $limits['step'] ) === 0 ) ) {
				$data['step'] = $limits['step'];
			}
		}

		if ( empty( $limits['min_qty'] ) && ! $product->is_type( 'group' ) && $limits['step'] > 0 ) {
			$data['min_value'] = $limits['step'];
		}

		return $data;
	}

	/**
	 * Validate an add to cart. Static because Pro 1.x unhooks it by this name.
	 *
	 * @since 1.1.0
	 * @param mixed $pass         Filter value.
	 * @param mixed $product_id   Product ID.
	 * @param mixed $quantity     Quantity.
	 * @param int   $variation_id Variation ID (default none).
	 * @return mixed
	 */
	public static function add_to_cart_validation( $pass, $product_id, $quantity, $variation_id = 0 ) {
		return wc_min_max_quantities()->make( self::class )->validate_add_to_cart( $pass, $product_id, $quantity, $variation_id );
	}

	/**
	 * Check the cart. Static because Pro 1.x unhooks it by this name.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function check_cart_items() {
		wc_min_max_quantities()->make( self::class )->check_cart();
	}

	/**
	 * Add to cart validation
	 *
	 * @param mixed $pass Filter value.
	 * @param mixed $product_id Product ID.
	 * @param mixed $quantity Quantity.
	 * @param int   $variation_id Variation ID (default none).
	 *
	 * @return mixed
	 */
	public function validate_add_to_cart( $pass, $product_id, $quantity, $variation_id = 0 ) {
		if ( $this->app->limits->is_allow_combination( $product_id ) || $this->app->limits->is_excluded( $product_id, $variation_id ) ) {
			return $pass;
		}

		$product_limits = $this->app->limits->get_product_limits( $product_id, $variation_id );

		// If it's a variation and overridden from variation level we will use conditions
		// from variation otherwise will check parent if that is not overridden fall back to global.
		$minmax_product_id = $product_id;
		if ( ! empty( $variation_id ) && 'yes' === get_post_meta( $variation_id, '_wcmmq_enable', true ) ) {
			$minmax_product_id = $variation_id;
		}

		$product = wc_get_product( $minmax_product_id );
		if ( ! $product instanceof \WC_Product ) {
			return $pass;
		}

		// Count items.
		$total_quantity = $quantity;
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( $item['product_id'] === $product_id ) {
				$total_quantity += $item['quantity'];
			}
		}

		if ( $product_limits['max_qty'] > 0 && ( $total_quantity > $product_limits['max_qty'] ) ) {
			/* translators: %1$s: Product name, %2$d: Maximum quantity */
			$message = sprintf( __( 'The maximum allowed quantity for %1$s is %2$s.', 'wc-min-max-quantities' ), esc_html( $product->get_formatted_name() ), number_format( $product_limits['max_qty'] ) );
			$this->add_notice( $message );

			return false;
		}

		if ( ! $this->app->limits->is_allow_combination( $product_id ) && $product_limits['min_qty'] > 0 && $total_quantity < $product_limits['min_qty'] ) {
			/* translators: %1$s: Product name, %2$d: Minimum quantity */
			$this->add_notice( sprintf( __( 'The minimum required quantity for %1$s is %2$s.', 'wc-min-max-quantities' ), $product->get_formatted_name(), number_format( $product_limits['min_qty'] ) ) );

			return false;
		}

		if ( ! $this->app->limits->is_allow_combination( $product_id ) && $product_limits['step'] > 0 && ( (int) $quantity % (int) $product_limits['step'] > 0 ) ) {
			/* translators: %1$s: Product name, %2$d: Group amount */
			$this->add_notice( sprintf( __( 'The quantity of %1$s must be purchased in groups of %2$s.', 'wc-min-max-quantities' ), $product->get_formatted_name(), $product_limits['step'], $product_limits['step'] - ( $quantity % $product_limits['step'] ) ) );

			return false;
		}

		// For cart level check for maximum only.
		$cart_limits = $this->app->limits->get_cart_limits();

		if ( $cart_limits['max_qty'] > 1 && WC()->cart->cart_contents_count > $cart_limits['max_qty'] ) {
			/* translators: %d: Maximum quantity */
			$this->add_notice( sprintf( __( 'The maximum allowed order quantity is %s.', 'wc-min-max-quantities' ), number_format( $cart_limits['max_qty'] ) ) );

			return false;
		}

		if ( $cart_limits['max_total'] > 1 && (int) WC()->cart->get_cart_total() > (int) wc_price( $cart_limits['max_total'] ) ) {
			/* translators: %s: Maximum amount */
			$this->add_notice( sprintf( __( 'The maximum allowed order total is %s.', 'wc-min-max-quantities' ), wc_price( $cart_limits['max_total'] ) ) );

			return false;
		}

		/**
		 * Filters whether a product can be added to the cart, once every limit has passed.
		 *
		 * @since 1.1.0
		 * @param bool      $pass         Whether the product can be added.
		 * @param int       $product_id   Product ID.
		 * @param int|float $quantity     Quantity being added.
		 * @param int       $variation_id Variation ID, 0 when there is none.
		 */
		return $this->app->apply_filters( 'add_to_cart_validation', $pass, $product_id, $quantity, $variation_id );
	}

	/**
	 * Check cart items.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function check_cart() {
		$product_ids = array();
		$quantities  = array();
		$line_amount = array();

		// if all the products in the cart is excluded product.
		$cart_excluded = true;

		foreach ( WC()->cart->get_cart() as $item ) {
			$product_id = $item['product_id'];
			if ( ! isset( $quantities[ $product_id ] ) ) {
				$quantities[ $product_id ] = $item['quantity'];
			} else {
				$quantities[ $product_id ] += $item['quantity'];
			}

			if ( ! isset( $line_amount[ $product_id ] ) ) {
				$line_amount[ $product_id ] = $item['data']->get_price() * $item['quantity'];
			} else {
				$line_amount[ $product_id ] += $item['data']->get_price() * $item['quantity'];
			}

			if ( $this->app->limits->is_excluded( $product_id ) ) {
				continue;
			}
			$cart_excluded = false;
			$product_ids[] = $product_id;
		}

		// bail if all the items in the cart is excluded.
		if ( $cart_excluded ) {
			return;
		}

		foreach ( $product_ids as $product_id ) {
			$product        = wc_get_product( $product_id );
			$product_limits = $this->app->limits->get_product_limits( $product_id );

			$quantity = ! empty( $quantities[ $product_id ] ) ? $quantities[ $product_id ] : 0;

			if ( $product_limits['max_qty'] > 0 && ( $quantity > $product_limits['max_qty'] ) ) {
				/* translators: %1$s: Product name, %2$d: Maximum quantity */
				$message = sprintf( __( 'The maximum allowed quantity for %1$s is %2$s.', 'wc-min-max-quantities' ), esc_html( $product->get_title() ), number_format( $product_limits['max_qty'] ) );
				remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
				$this->add_notice( $message );

				return;
			}

			if ( $product_limits['min_qty'] > 0 && $quantity < $product_limits['min_qty'] ) {
				/* translators: %1$s: Product name, %2$d: Minimum quantity */
				$this->add_notice( sprintf( __( 'The minimum required quantity for %1$s is %2$s.', 'wc-min-max-quantities' ), esc_html( $product->get_formatted_name() ), number_format( $product_limits['min_qty'] ) ) );
				remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

				return;
			}
			if ( $product_limits['step'] > 0 && ( (float) $quantity % (float) $product_limits['step'] > 0 ) ) {
				/* translators: %1$s: Product name, %2$d: quantity amount */
				$this->add_notice( sprintf( __( '%1$s must be bought in groups of %2$s. Please increase or decrease the quantity to continue.', 'wc-min-max-quantities' ), $product->get_formatted_name(), $product_limits['step'], $product_limits['step'] - ( $quantity % $product_limits['step'] ) ) );
				remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

				return;
			}
		}

		$order_quantity = array_sum( array_values( $quantities ) );
		$order_total    = array_sum( array_values( $line_amount ) );
		$cart_limits    = $this->app->limits->get_cart_limits();

		if ( (int) $cart_limits['min_qty'] > 0 && $order_quantity < (int) $cart_limits['min_qty'] ) {
			/* translators: %d: Minimum amount of items in the cart */
			$this->add_notice( sprintf( __( 'The minimum required quantity in the cart is %s. Please consider increasing the quantity in your cart.', 'wc-min-max-quantities' ), (int) $cart_limits['min_qty'] ) );
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

			return;

		}

		if ( (int) $cart_limits['max_qty'] > 0 && $order_quantity > (int) $cart_limits['max_qty'] ) {
			/* translators: %d: Maximum amount of items in the cart */
			$this->add_notice( sprintf( __( 'The maximum allowed order quantity is %s. Please reduce the quantity in your cart.', 'wc-min-max-quantities' ), (int) $cart_limits['max_qty'] ) );
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

			return;
		}

		if ( (int) $cart_limits['min_total'] > 0 && $order_total < (int) $cart_limits['min_total'] ) {
			/* translators: %d: Minimum amount of items in the cart */
			$this->add_notice( sprintf( __( 'The minimum allowed order total value is %s. Please consider increasing the quantity in your cart.', 'wc-min-max-quantities' ), wc_price( $cart_limits['min_total'] ) ) );
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

			return;

		}

		if ( (int) $cart_limits['max_total'] > 0 && $order_total > (int) $cart_limits['max_total'] ) {
			/* translators: %d: Maximum amount of items in the cart */
			$this->add_notice( sprintf( __( 'The maximum allowed order total value is %s. Please reduce the quantity in your cart.', 'wc-min-max-quantities' ), wc_price( $cart_limits['max_total'] ) ) );
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );

			return;
		}
	}

	/**
	 * Modify quantity for add to cart action inside loop to respect minimum rules.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @return int
	 */
	public function set_cart_quantity( $product_id ) {
		if ( ! doing_action( 'wc_ajax_add_to_cart' ) ) {
			return $product_id;
		}
		$quantity = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 1;
		if ( empty( $quantity ) ) {
			return $product_id;
		}
		$product = wc_get_product( $product_id );

		if ( ! $product instanceof \WC_Product || 'variable' === $product->get_type() ) {
			return $product_id;
		}

		if ( $this->app->limits->is_excluded( $product_id ) ) {
			return $product_id;
		}

		$product_limits = $this->app->limits->get_product_limits( $product_id );
		$quantity       = 0;

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( (int) $product_id === (int) $cart_item['product_id'] ) {
				$quantity = $cart_item['quantity'];
				break; // Stop the loop if product is found.
			}
		}

		if ( $quantity < $product_limits['min_qty'] ) {
			$_REQUEST['quantity'] = $product_limits['min_qty'] - $quantity;

			return $product_id;
		}

		if ( $product_limits['step'] ) {
			if ( $product_limits['step'] > $quantity ) {
				$_REQUEST['quantity'] = $product_limits['step'] - $quantity;

				return $product_id;
			}

			$remainder = $quantity % $product_limits['step'];

			if ( 0 === $remainder ) {
				$_REQUEST['quantity'] = $product_limits['step'];
			} else {
				$_REQUEST['quantity'] = $product_limits['step'] - $remainder;
			}

			return $product_id;
		}

		return $product_id;
	}

	/**
	 * If the minimum allowed quantity for purchase is lower than the current stock, we need to
	 * let the user know that they are on backorder, or out of stock.
	 *
	 * @param array       $args List of arguments.
	 * @param \WC_Product $product Product object.
	 */
	public function maybe_show_backorder_message( $args, $product ) {
		$product_id   = $product->get_id();
		$variation_id = null;

		if ( $product->is_type( 'variation' ) ) {
			$product_id   = $product->get_parent_id();
			$variation_id = $product->get_id();
		}

		if ( ! $product->managing_stock() || $this->app->limits->is_excluded( $product_id, $variation_id ) ) {
			return $args;
		}

		$product_limits = $this->app->limits->get_product_limits( $product_id, $variation_id );

		// If the minimum quantity allowed for purchase is smaller than the amount in stock, we need
		// clearer messaging.
		if ( $product_limits['min_qty'] > 0 && $product->get_stock_quantity() < $product_limits['min_qty'] ) {
			if ( $product->backorders_allowed() ) {
				return array(
					'availability' => __( 'Available on backorder', 'wc-min-max-quantities' ),
					'class'        => 'available-on-backorder',
				);
			}

			return array(
				'availability' => __( 'Out of stock', 'wc-min-max-quantities' ),
				'class'        => 'out-of-stock',
			);
		}

		return $args;
	}

	/**
	 * Adds variation min max settings to be used by JS.
	 *
	 * @param array                $data Available variation data.
	 * @param \WC_Product          $product Product object.
	 * @param \WC_Product_Variable $variation Variation object.
	 *
	 * @return array $data
	 */
	public function available_variation( $data, $product, $variation ) {
		if ( $this->app->limits->is_excluded( $product->get_id(), $variation->get_id() ) || $this->app->limits->is_allow_combination( $product->get_id() ) ) {
			return $data;
		}

		$product_limits = $this->app->limits->get_product_limits( $product->get_id(), $variation->get_id() );

		if ( ! empty( $product_limits['min_qty'] ) ) {
			if ( $product->managing_stock() && $product->backorders_allowed() && absint( $product_limits['min_qty'] ) > $product->get_stock_quantity() ) {
				$data['min_qty'] = $product->get_stock_quantity();

			} else {
				$data['min_qty'] = $product_limits['min_qty'];
			}
		}

		if ( ! empty( $product_limits['max_qty'] ) ) {

			if ( $product->managing_stock() && $product->backorders_allowed() ) {
				$data['max_qty'] = $product_limits['max_qty'];

			} elseif ( $product->managing_stock() && absint( $product_limits['max_qty'] ) > $product->get_stock_quantity() ) {
				$data['max_qty'] = $product->get_stock_quantity();

			} else {
				$data['max_qty'] = $product_limits['max_qty'];
			}
		}

		if ( ! empty( $product_limits['step'] ) ) {
			$data['step'] = 1;
			// If both minimum and maximum quantity are set, make sure both are equally divisible by quantity step of quantity.
			if ( $product_limits['max_qty'] && $product_limits['min_qty'] ) {
				if ( absint( $product_limits['max_qty'] ) % absint( $product_limits['min_qty'] ) === 0 && absint( $product_limits['max_qty'] ) % absint( $product_limits['step'] ) === 0 ) {
					$data['step'] = $product_limits['step'];
				}
			} elseif ( ! $product_limits['max_qty'] || absint( $product_limits['max_qty'] ) % absint( $product_limits['step'] ) === 0 ) {
				$data['step'] = $product_limits['step'];
			}

			// Set the minimum only when minimum is not set.
			if ( ! $product_limits['min_qty'] ) {
				$data['min_qty'] = $product_limits['step'];
			}
		}

		if ( ! is_cart() ) {
			if ( ! $product_limits['min_qty'] && $product_limits['step'] ) {
				$data['input_value'] = $product_limits['step'];
			} else {
				$data['input_value'] = ! empty( $product_limits['min_qty'] ) ? $product_limits['min_qty'] : 1;
			}
		}

		return $data;
	}
}

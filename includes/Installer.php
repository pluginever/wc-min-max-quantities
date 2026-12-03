<?php

namespace PluginEver\MinMaxQuantities;

defined( 'ABSPATH' ) || exit;

/**
 * Installs the plugin and runs the updates of older releases.
 *
 * @since   1.1.4
 * @package PluginEver\MinMaxQuantities
 *
 * @extends B8\Component<Plugin>
 */
class Installer extends B8\Component {

	/**
	 * Update routines, keyed by the version that introduced them.
	 *
	 * @since 1.1.4
	 * @var array<string, string|array<int, string>>
	 */
	protected array $updates = array(
		'1.0.8' => 'update_108',
		'1.1.0' => array( 'update_110_settings', 'update_110_categories', 'update_110_products' ),
		'1.1.5' => 'update_115',
	);

	/**
	 * Register hooks.
	 *
	 * @since 1.1.4
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'check_update' ), 0 );
	}

	/**
	 * Install or update when the stored version is behind the plugin.
	 *
	 * @since 1.1.4
	 * @return void
	 */
	public function check_update(): void {
		$db_version = $this->app->options->get_db_version();

		if ( wp_doing_ajax() || defined( 'IFRAME_REQUEST' ) || version_compare( $db_version, $this->app->version, '>=' ) ) {
			return;
		}

		$this->install();

		$versions = array_keys( $this->updates );
		usort( $versions, 'version_compare' );

		if ( version_compare( $db_version, end( $versions ), '<' ) ) {
			$this->update();
		} else {
			$this->app->options->update_db_version( $this->app->version, true );
		}
	}

	/**
	 * Run every update routine newer than the stored version.
	 *
	 * @since 1.1.4
	 * @return void
	 */
	public function update(): void {
		$db_version = $this->app->options->get_db_version();

		foreach ( $this->updates as $version => $callbacks ) {
			if ( version_compare( $db_version, $version, '>=' ) ) {
				continue;
			}

			foreach ( (array) $callbacks as $callback ) {
				$this->app->logger->info( sprintf( 'Updating to %s from %s', $version, $db_version ) );

				// A routine that returns true has more batches to run on a later request.
				if ( call_user_func( array( $this, $callback ) ) ) {
					continue;
				}

				$this->app->options->update_db_version( $version, true );
				$this->app->notices->add(
					array(
						'type'    => 'success',
						'message' => sprintf(
							/* translators: 1: plugin name 2: version number */
							__( '%1$s updated to version %2$s successfully.', 'wc-min-max-quantities' ),
							'<strong>' . __( 'Min Max Quantities', 'wc-min-max-quantities' ) . '</strong>',
							'<strong>' . $version . '</strong>'
						),
					)
				);
			}
		}
	}

	/**
	 * Install the plugin.
	 *
	 * @since 1.1.4
	 * @return void
	 */
	public function install(): void {
		if ( ! is_blog_installed() ) {
			return;
		}

		$this->app->options->update_db_version( $this->app->version, true );
		add_option( 'wc_min_max_quantities_install_date', current_time( 'mysql' ) );
		set_transient( 'wc_min_max_quantities_activated', true, 30 );
		set_transient( 'wc_min_max_quantities_activation_redirect', true, 30 );
		add_option( 'wc_min_max_quantities_installed', wp_date( 'U' ) );
	}

	/**
	 * Update to 1.0.8: flatten the old settings arrays into options.
	 *
	 * @since 1.0.8
	 * @return void
	 */
	public static function update_108(): void {
		$general_settings  = get_option( 'wc_minmax_quantity_general_settings' );
		$advanced_settings = get_option( 'wc_minmax_quantity_advanced_settings' );

		update_option( 'wc_minmax_quantities_min_product_quantity', isset( $general_settings['min_product_quantity'] ) ? $general_settings['min_product_quantity'] : false );
		update_option( 'wc_minmax_quantities_max_product_quantity', isset( $general_settings['max_product_quantity'] ) ? $general_settings['max_product_quantity'] : false );
		update_option( 'wc_minmax_quantities_min_product_price', isset( $general_settings['min_cart_price'] ) ? $general_settings['min_cart_price'] : false );
		update_option( 'wc_minmax_quantities_max_product_price', isset( $general_settings['max_cart_price'] ) ? $general_settings['max_cart_price'] : false );

		$hide_checkout = isset( $general_settings['hide_checkout'] ) ? $general_settings['hide_checkout'] : false;
		update_option( 'wc_minmax_quantities_hide_checkout', 'on' === $hide_checkout ? 'yes' : $hide_checkout );

		update_option( 'wc_minmax_quantities_min_cart_total_price', isset( $advanced_settings['min_cart_total_price'] ) ? $advanced_settings['min_cart_total_price'] : false );
		update_option( 'wc_minmax_quantities_max_cart_total_price', isset( $advanced_settings['max_cart_total_price'] ) ? $advanced_settings['max_cart_total_price'] : false );
	}

	/**
	 * Update to 1.1.0: map the old settings to the general keys.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function update_110_settings(): void {
		$updated_settings  = array();
		$general_settings  = get_option( 'wc_minmax_quantity_general_settings', array() );
		$advanced_settings = get_option( 'wc_minmax_quantity_advanced_settings', array() );

		$general_keys = array(
			'min_product_quantity' => 'general_min_product_quantity',
			'max_product_quantity' => 'general_max_product_quantity',
			'min_cart_price'       => 'general_min_order_quantity',
			'max_cart_price'       => 'general_max_order_quantity',
			'min_cart_total_price' => 'general_min_order_amount',
			'max_cart_total_price' => 'general_max_order_amount',
		);

		foreach ( $general_keys as $old_key => $new_key ) {
			if ( ! empty( $general_settings[ $old_key ] ) ) {
				$updated_settings[ $new_key ] = absint( $general_settings[ $old_key ] );
			}
		}

		// Known defect, repaired by T004: the two quantity keys land on the maximum order amount.
		$advanced_keys = array(
			'min_cart_total_price'    => 'general_min_order_amount',
			'max_cart_total_price'    => 'general_max_order_amount',
			'min_cart_total_quantity' => 'general_max_order_amount',
			'max_cart_total_quantity' => 'general_max_order_amount',
		);

		foreach ( $advanced_keys as $old_key => $new_key ) {
			if ( ! empty( $advanced_settings[ $old_key ] ) ) {
				$updated_settings[ $new_key ] = absint( $advanced_settings[ $old_key ] );
			}
		}

		foreach ( $updated_settings as $key => $value ) {
			update_option( $key, $value );
		}
	}

	/**
	 * Update to 1.1.0: move the category limits to the new term meta keys.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function update_110_categories(): void {
		$categories = get_categories(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		$term_metas = array(
			'cat_min_quantity' => '_wc_min_max_quantities_min_qty',
			'cat_max_quantity' => '_wc_min_max_quantities_max_qty',
			'cat_min_price'    => '_wc_min_max_quantities_min_total',
			'cat_max_price'    => '_wc_min_max_quantities_max_total',
		);

		foreach ( $categories as $term_id ) {
			foreach ( $term_metas as $old_key => $new_key ) {
				$value = get_term_meta( $term_id, $old_key, true );
				if ( ! empty( $value ) ) {
					update_term_meta( $term_id, $new_key, $value );
				}
				delete_term_meta( $term_id, $old_key );
			}
		}
	}

	/**
	 * Update to 1.1.0: move the product limits to the new meta keys, one batch per request.
	 *
	 * @since 1.1.0
	 * @return bool True while products remain.
	 */
	public static function update_110_products(): bool {
		$migrated = get_option( 'wc_minmax_quantities_migrated_products', array() );
		$products = get_posts(
			array(
				'post_type'   => array( 'product', 'product_variation' ),
				'post_status' => 'any',
				'exclude'     => wp_parse_id_list( $migrated ),
				'fields'      => 'ids',
			)
		);

		if ( empty( $products ) ) {
			delete_option( 'wc_minmax_quantities_migrated_products' );

			return false;
		}

		foreach ( $products as $product_id ) {
			$product = wc_get_product( $product_id );

			if ( 'variation' === $product->get_type() ) {
				$post_metas = array(
					'manage_minmax_quantities'       => '_wc_min_max_quantities_override',
					'vr_minmax_product_min_quantity' => '_wc_min_max_quantities_min_qty',
					'vr_minmax_product_max_quantity' => '_wc_min_max_quantities_max_qty',
					'vr_minmax_product_min_price'    => '_wc_min_max_quantities_min_total',
					'vr_minmax_product_max_price'    => '_wc_min_max_quantities_max_total',
				);
			} else {
				$post_metas = array(
					'_minmax_product_min_quantity' => '_wc_min_max_quantities_min_qty',
					'_minmax_product_max_quantity' => '_wc_min_max_quantities_max_qty',
					'_minmax_product_min_price'    => '_wc_min_max_quantities_min_total',
					'_minmax_product_max_price'    => '_wc_min_max_quantities_max_total',
					'_minmax_ignore_global'        => '_wc_min_max_quantities_override',
				);
			}

			foreach ( $post_metas as $old_key => $new_key ) {
				$value = get_post_meta( $product_id, $old_key, true );
				if ( $value ) {
					update_post_meta( $product_id, $new_key, $value );
				}

				delete_post_meta( $product_id, $old_key );
			}
		}

		update_option( 'wc_minmax_quantities_migrated_products', array_merge( $migrated, $products ) );

		return true;
	}

	/**
	 * Update to 1.1.5: move the settings array and product meta to the wcmmq keys.
	 *
	 * @since 1.1.5
	 * @return void
	 */
	public static function update_115(): void {
		global $wpdb;

		$settings = get_option( 'wc_min_max_quantities_settings', array() );
		$map      = array(
			'general_min_product_quantity'  => 'wcmmq_min_qty',
			'general_max_product_quantity'  => 'wcmmq_max_qty',
			'general_product_quantity_step' => 'wcmmq_step',
			'general_min_order_quantity'    => 'wcmmq_min_cart_qty',
			'general_max_order_quantity'    => 'wcmmq_max_cart_qty',
			'general_min_order_amount'      => 'wcmmq_min_cart_total',
			'general_max_order_amount'      => 'wcmmq_max_cart_total',
		);

		foreach ( $map as $old_key => $new_key ) {
			if ( isset( $settings[ $old_key ] ) ) {
				update_option( $new_key, $settings[ $old_key ] );
			}
		}

		$post_meta = array(
			'_wc_min_max_quantities_min_qty'  => '_wcmmq_min_qty',
			'_wc_min_max_quantities_max_qty'  => '_wcmmq_max_qty',
			'_wc_min_max_quantities_step'     => '_wcmmq_step',
			'_wc_min_max_quantities_excluded' => '_wcmmq_disable',
			'_wc_min_max_quantities_override' => '_wcmmq_enable',
		);

		foreach ( $post_meta as $old_key => $new_key ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_key = %s WHERE meta_key = %s", $new_key, $old_key ) );
		}
	}
}

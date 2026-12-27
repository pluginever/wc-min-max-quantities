<?php

namespace PluginEver\MinMaxQuantities\Admin;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the limit fields on the product screen.
 *
 * @since   3.0.0
 * @package PluginEver\MinMaxQuantities\Admin
 *
 * @extends Component<Plugin>
 */
class Products extends Component {

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'render_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_fields' ) );
	}

	/**
	 * Render the limit fields in the General tab.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function render_fields(): void {
		global $post;

		$this->app->scripts->enqueue_script( 'wcmmq-product-data', 'product-data.js', array(), true );
		?>
		<div class="options_group wcmmq-product-settings">
			<?php
			woocommerce_wp_checkbox(
				array(
					'id'          => '_wcmmq_disable',
					'label'       => __( 'Exclude Min/Max Rule', 'wc-min-max-quantities' ),
					'description' => __( 'Exclude this product from all Min/Max rules.', 'wc-min-max-quantities' ),
				)
			);
			woocommerce_wp_checkbox(
				array(
					'id'          => '_wcmmq_enable',
					'label'       => __( 'Override Global', 'wc-min-max-quantities' ),
					'description' => __( 'Global Min/Max rules will be overridden by local settings if checked.', 'wc-min-max-quantities' ),
				)
			);

			/**
			 * Fires on the product screen, between the two checkboxes and the override fields.
			 *
			 * @since 1.1.0
			 */
			$this->app->do_action( 'before_override_settings' );

			$settings = get_post_meta( $post->ID, '_wcmmq_enable', true );
			$class    = 'yes' === $settings ? '' : ' hidden';
			echo '<div class="wcmmq-override-settings' . esc_attr( $class ) . '">';

			/**
			 * Fires above the override fields, inside the box that Override Global shows and hides.
			 *
			 * @since 1.1.0
			 */
			$this->app->do_action( 'override_settings_top' );

			woocommerce_wp_text_input(
				array(
					'id'                => '_wcmmq_min_qty',
					'label'             => __( 'Minimum quantity', 'wc-min-max-quantities' ),
					'description'       => __( 'Set an allowed minimum number of items customers can purchase for this product. For no restrictions, set 0.', 'wc-min-max-quantities' ),
					'desc_tip'          => true,
					'type'              => 'number',
					'custom_attributes' => array(
						'step' => 'any',
						'min'  => '0',
					),
				)
			);

			woocommerce_wp_text_input(
				array(
					'id'                => '_wcmmq_max_qty',
					'label'             => __( 'Maximum quantity', 'wc-min-max-quantities' ),
					'description'       => __( 'Set an allowed maximum number of items customers can purchase for this product. For no restrictions, set 0.', 'wc-min-max-quantities' ),
					'desc_tip'          => true,
					'type'              => 'number',
					'custom_attributes' => array(
						'step' => 'any',
						'min'  => '0',
					),
				)
			);

			woocommerce_wp_text_input(
				array(
					'id'                => '_wcmmq_step',
					'label'             => __( 'Quantity step', 'wc-min-max-quantities' ),
					'description'       => __( 'Enter a number that will increment or decrement every time a quantity is changed for this product.', 'wc-min-max-quantities' ),
					'desc_tip'          => true,
					'type'              => 'number',
					'custom_attributes' => array(
						'step' => 'any',
						'min'  => '0',
					),
				)
			);

			/**
			 * Fires below the override fields, inside the box that Override Global shows and hides.
			 *
			 * @since 1.1.0
			 */
			$this->app->do_action( 'override_settings_bottom' );

			echo '</div>';

			/**
			 * Fires after the override fields, outside the box that Override Global shows and hides.
			 *
			 * @since 1.1.0
			 */
			$this->app->do_action( 'after_override_settings' );
			?>
		</div>
		<?php
	}

	/**
	 * Save the limit fields.
	 *
	 * @since 3.0.0
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public function save_fields( int $product_id ): void {
		$nonce   = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_key( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		$product = wc_get_product( $product_id );

		if ( ! $product || ! wp_verify_nonce( $nonce, 'woocommerce_save_data' ) ) {
			return;
		}

		foreach ( array( '_wcmmq_min_qty', '_wcmmq_max_qty', '_wcmmq_step' ) as $key ) {
			$value = isset( $_POST[ $key ] ) ? max( 0.0, floatval( wp_unslash( $_POST[ $key ] ) ) ) : 0.0;
			$product->update_meta_data( $key, (string) $value );
		}

		foreach ( array( '_wcmmq_disable', '_wcmmq_enable' ) as $key ) {
			$product->update_meta_data( $key, isset( $_POST[ $key ] ) ? 'yes' : 'no' );
		}

		$product->save();
	}
}

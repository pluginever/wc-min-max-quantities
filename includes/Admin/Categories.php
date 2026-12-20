<?php

namespace PluginEver\MinMaxQuantities\Admin;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Shows the limit fields on the product category screens. Pro turns them on and saves them.
 *
 * @since   3.0.0
 * @package PluginEver\MinMaxQuantities\Admin
 *
 * @extends Component<Plugin>
 */
class Categories extends Component {

	/**
	 * Register hooks.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_action( 'product_cat_add_form_fields', array( $this, 'render_fields' ), 20 );
		add_action( 'product_cat_edit_form_fields', array( $this, 'render_fields' ), 20 );
	}

	/**
	 * Enqueue the styles on the category screens.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function enqueue_styles(): void {
		$screen = get_current_screen();

		if ( $screen && 'edit-product_cat' === $screen->id ) {
			$this->app->scripts->enqueue_style( 'wcmmq-category-limits', 'category-limits.css' );
		}
	}

	/**
	 * Render the limit fields.
	 *
	 * @since 3.0.0
	 * @param \WP_Term|string $term Category being edited, or the taxonomy name on the add form.
	 * @return void
	 */
	public function render_fields( $term ): void {
		$enabled = isset( $this->app->pro_limits );

		// Pro 1.x prints its own category fields.
		if ( ! $enabled && $this->app->is_pro_active() ) {
			return;
		}

		$currency = ' (' . get_woocommerce_currency_symbol() . ')';
		$groups   = array(
			'product_limits'  => array(
				'title'       => __( 'Product limits', 'wc-min-max-quantities' ),
				'label'       => __( 'Limit each product in this category', 'wc-min-max-quantities' ),
				'description' => __( 'These limits apply to every product in this category, unless the product has limits of its own. Leave a field empty for no limit.', 'wc-min-max-quantities' ),
				'fields'      => array(
					'min_qty'   => __( 'Minimum quantity', 'wc-min-max-quantities' ),
					'max_qty'   => __( 'Maximum quantity', 'wc-min-max-quantities' ),
					'min_total' => __( 'Minimum total', 'wc-min-max-quantities' ) . $currency,
					'max_total' => __( 'Maximum total', 'wc-min-max-quantities' ) . $currency,
					'step'      => __( 'Quantity step', 'wc-min-max-quantities' ),
				),
			),
			'category_limits' => array(
				'title'       => __( 'Category limits', 'wc-min-max-quantities' ),
				'label'       => __( 'Limit the products in this category together', 'wc-min-max-quantities' ),
				'description' => __( 'These limits apply to everything in the cart from this category, added together. Leave a field empty for no limit.', 'wc-min-max-quantities' ),
				'fields'      => array(
					'min_cat_qty'      => __( 'Minimum quantity', 'wc-min-max-quantities' ),
					'max_cat_qty'      => __( 'Maximum quantity', 'wc-min-max-quantities' ),
					'min_cat_total'    => __( 'Minimum total', 'wc-min-max-quantities' ) . $currency,
					'max_cat_total'    => __( 'Maximum total', 'wc-min-max-quantities' ) . $currency,
					'min_cat_products' => __( 'Minimum products', 'wc-min-max-quantities' ),
					'max_cat_products' => __( 'Maximum products', 'wc-min-max-quantities' ),
				),
			),
		);

		$term_id = $term instanceof \WP_Term ? $term->term_id : 0;
		$row     = $term_id ? 'tr' : 'div';

		if ( ! $enabled ) {
			$upgrade_url = add_query_arg(
				array(
					'utm_source' => 'plugin',
					'utm_medium' => 'category',
				),
				$this->app->upgrade_url
			);

			printf( '<%s class="form-field">', esc_attr( $row ) );
			echo $term_id ? '<th scope="row">' : '<div>';
			esc_html_e( 'Min/Max limits', 'wc-min-max-quantities' );
			printf( ' <span class="wcmmq-category-limits__pro">%s</span>', esc_html__( 'Pro', 'wc-min-max-quantities' ) );
			echo $term_id ? '</th><td>' : '</div>';
			printf(
				'<p>%1$s <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a></p>',
				esc_html__( 'Set limits once for a whole category.', 'wc-min-max-quantities' ),
				esc_url( $upgrade_url ),
				esc_html__( 'Upgrade to Pro', 'wc-min-max-quantities' )
			);
			echo $term_id ? '</td>' : '';
			printf( '</%s>', esc_attr( $row ) );
		}

		foreach ( $groups as $key => $group ) {
			printf( '<%1$s class="form-field wcmmq-category-limits%2$s">', esc_attr( $row ), $enabled ? '' : ' is-locked' );
			echo $term_id ? '<th scope="row">' : '';
			printf( '<label for="wcmmq_%1$s">%2$s</label>', esc_attr( $key ), esc_html( $group['title'] ) );
			echo $term_id ? '</th><td>' : '';
			?>
			<label class="wcmmq-category-limits__toggle">
				<input type="checkbox" name="wcmmq_<?php echo esc_attr( $key ); ?>" id="wcmmq_<?php echo esc_attr( $key ); ?>" value="yes" <?php checked( get_term_meta( $term_id, "_wcmmq_{$key}", true ), 'yes' ); ?> <?php disabled( ! $enabled ); ?>/>
				<?php echo esc_html( $group['label'] ); ?>
			</label>
			<p class="description"><?php echo esc_html( $group['description'] ); ?></p>
			<div class="wcmmq-category-limits__fields" role="group" aria-label="<?php echo esc_attr( $group['title'] ); ?>">
				<?php foreach ( $group['fields'] as $name => $label ) : ?>
					<?php $value = (float) get_term_meta( $term_id, "_wcmmq_{$name}", true ); ?>
					<div>
						<label for="wcmmq_<?php echo esc_attr( $name ); ?>"><?php echo wp_kses_post( $label ); ?></label>
						<input type="number" name="wcmmq_<?php echo esc_attr( $name ); ?>" id="wcmmq_<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value > 0 ? (string) $value : '' ); ?>" min="0" step="any" <?php disabled( ! $enabled ); ?>/>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			echo $term_id ? '</td>' : '';
			printf( '</%s>', esc_attr( $row ) );
		}
	}
}

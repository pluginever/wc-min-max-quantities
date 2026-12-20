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
	 * @param \WP_Term|string $term Category being edited, or the taxonomy name on the Add new category form.
	 * @return void
	 */
	public function render_fields( $term ): void {
		$enabled = isset( $this->app->pro_limits );

		// Pro 1.x prints its own fields.
		if ( ! $enabled && $this->app->is_pro_active() ) {
			return;
		}

		$term_id  = $term instanceof \WP_Term ? $term->term_id : 0;
		$currency = get_woocommerce_currency_symbol();

		/* translators: %s: currency symbol */
		$min_total = sprintf( __( 'Minimum total (%s)', 'wc-min-max-quantities' ), $currency );
		/* translators: %s: currency symbol */
		$max_total = sprintf( __( 'Maximum total (%s)', 'wc-min-max-quantities' ), $currency );

		$groups = array(
			'product_limits'  => array(
				'title'       => __( 'Product limits', 'wc-min-max-quantities' ),
				'label'       => __( 'Limit each product in this category', 'wc-min-max-quantities' ),
				'description' => __( 'These limits apply to every product in this category, unless the product has limits of its own. Leave a field empty for no limit.', 'wc-min-max-quantities' ),
				'fields'      => array(
					'min_qty'   => __( 'Minimum quantity', 'wc-min-max-quantities' ),
					'max_qty'   => __( 'Maximum quantity', 'wc-min-max-quantities' ),
					'min_total' => $min_total,
					'max_total' => $max_total,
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
					'min_cat_total'    => $min_total,
					'max_cat_total'    => $max_total,
					'min_cat_products' => __( 'Minimum products', 'wc-min-max-quantities' ),
					'max_cat_products' => __( 'Maximum products', 'wc-min-max-quantities' ),
				),
			),
		);

		$upgrade_url = add_query_arg(
			array(
				'utm_source' => 'plugin',
				'utm_medium' => 'category',
			),
			$this->app->upgrade_url
		);

		if ( $term_id ) {
			?>
			<?php if ( ! $enabled ) : ?>
				<tr class="form-field">
					<th scope="row">
						<?php esc_html_e( 'Min/Max limits', 'wc-min-max-quantities' ); ?>
						<span class="wcmmq-category-limits__pro"><?php esc_html_e( 'Pro', 'wc-min-max-quantities' ); ?></span>
					</th>
					<td>
						<p>
							<?php esc_html_e( 'Set limits once for a whole category.', 'wc-min-max-quantities' ); ?>
							<a href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro', 'wc-min-max-quantities' ); ?></a>
						</p>
					</td>
				</tr>
			<?php endif; ?>
			<?php foreach ( $groups as $name => $group ) : ?>
				<tr class="form-field wcmmq-category-limits">
					<th scope="row">
						<label for="wcmmq_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $group['title'] ); ?></label>
					</th>
					<td><?php $this->render_group( $name, $group, $term_id, $enabled ); ?></td>
				</tr>
			<?php endforeach; ?>
			<?php
			return;
		}
		?>
		<?php if ( ! $enabled ) : ?>
			<div class="form-field">
				<?php esc_html_e( 'Min/Max limits', 'wc-min-max-quantities' ); ?>
				<span class="wcmmq-category-limits__pro"><?php esc_html_e( 'Pro', 'wc-min-max-quantities' ); ?></span>
				<p>
					<?php esc_html_e( 'Set limits once for a whole category.', 'wc-min-max-quantities' ); ?>
					<a href="<?php echo esc_url( $upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to Pro', 'wc-min-max-quantities' ); ?></a>
				</p>
			</div>
		<?php endif; ?>
		<?php foreach ( $groups as $name => $group ) : ?>
			<div class="form-field wcmmq-category-limits">
				<label for="wcmmq_<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $group['title'] ); ?></label>
				<?php $this->render_group( $name, $group, $term_id, $enabled ); ?>
			</div>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Render a group's checkbox and fields with the category's saved values.
	 *
	 * @since 3.0.0
	 * @param string               $name    Group name.
	 * @param array<string, mixed> $group   Group title, label, description and field labels.
	 * @param int                  $term_id Category ID, 0 for a new category.
	 * @param bool                 $enabled Whether the fields can be filled in.
	 * @return void
	 */
	protected function render_group( string $name, array $group, int $term_id, bool $enabled ): void {
		$active = 'yes' === get_term_meta( $term_id, "_wcmmq_{$name}", true );
		?>
		<label class="wcmmq-category-limits__toggle">
			<input type="checkbox" name="wcmmq_<?php echo esc_attr( $name ); ?>" id="wcmmq_<?php echo esc_attr( $name ); ?>" value="yes" <?php checked( $active ); ?> <?php disabled( ! $enabled ); ?>/>
			<?php echo esc_html( $group['label'] ); ?>
		</label>
		<p class="description"><?php echo esc_html( $group['description'] ); ?></p>
		<div class="wcmmq-category-limits__fields" role="group" aria-label="<?php echo esc_attr( $group['title'] ); ?>">
			<?php foreach ( $group['fields'] as $key => $label ) : ?>
				<?php $value = (float) get_term_meta( $term_id, "_wcmmq_{$key}", true ); ?>
				<div>
					<label for="wcmmq_<?php echo esc_attr( $key ); ?>"><?php echo wp_kses_post( $label ); ?></label>
					<input type="number" name="wcmmq_<?php echo esc_attr( $key ); ?>" id="wcmmq_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value > 0 ? $value : '' ); ?>" min="0" step="any" <?php disabled( ! $enabled ); ?>/>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}
}

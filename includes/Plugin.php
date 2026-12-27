<?php

namespace PluginEver\MinMaxQuantities;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 *
 * @since   1.0.0
 * @package PluginEver\MinMaxQuantities
 *
 * @property Services\Limits $limits   Which limits apply.
 * @property \PluginEver\MinMaxQuantitiesPro\Services\Limits $pro_limits Role and category limits, bound by Pro.
 * @property \PluginEver\MinMaxQuantitiesPro\Rules\Rules $rules Rules, bound by Pro.
 * @property Settings        $settings Plugin settings.
 * @property Integrations\Integrations $integrations Integrations registry.
 * @property string $settings_url Settings screen URL.
 * @property string $upgrade_url  Pro landing page URL.
 * @property string $docs_url     Documentation home URL.
 * @property string $support_url  Support URL.
 * @property string $review_url   Review URL.
 */
final class Plugin extends B8\App {

	/**
	 * Components to register.
	 *
	 * @since 1.0.0
	 * @var array<int, class-string>
	 */
	protected array $components = array(
		Installer::class,
		Cart::class,
		Blocks::class,
		Admin\Admin::class,
		Integrations\Integrations::class,
		RestAPI\Routes::class,
	);

	/**
	 * Register hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function bootstrap(): void {
		define( 'WCMMQ_FILE', $this->file );
		define( 'WCMMQ_VERSION', $this->version );

		$this->bind( 'limits', Services\Limits::class );
		$this->bind( 'settings', Settings::class );
		$this->alias( Integrations\Integrations::class, 'integrations' );

		// Shop managers open the plugin screen, which reads the notices.
		$this->notices->capability( 'manage_woocommerce' );

		// Limits pass through filters that can depend on the current user, so they must not outlive the request.
		wp_cache_add_non_persistent_groups( array( 'wc-min-max-quantities' ) );

		add_action( 'woocommerce_loaded', array( $this, 'woocommerce_loaded' ), 0 );
		add_filter( 'plugin_action_links_' . $this->basename(), array( $this, 'plugin_action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
	}

	/**
	 * Install the plugin on activation.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function activate(): void {
		$this->make( Installer::class )->install();
	}

	/**
	 * Boot the components once WooCommerce is loaded.
	 *
	 * @since 2.0.0
	 * @return void
	 */
	public function woocommerce_loaded(): void {
		$this->boot( $this->components );

		/**
		 * Fires after the plugin has booted its components.
		 *
		 * @since 2.0.0
		 */
		$this->do_action( 'loaded' );
	}

	/**
	 * Add plugin action links.
	 *
	 * @since 1.0.0
	 * @param array<string, string> $links Plugin action links.
	 * @return array<string, string>
	 */
	public function plugin_action_links( array $links ): array {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $this->settings_url ),
			esc_html__( 'Settings', 'wc-min-max-quantities' )
		);

		$plugin_links = array( 'settings' => $settings );

		if ( ! $this->is_pro_active() ) {
			$upgrade_url = add_query_arg(
				array(
					'utm_source' => 'plugin',
					'utm_medium' => 'plugins',
				),
				$this->upgrade_url
			);

			$plugin_links['go_pro'] = sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer"><strong>%s</strong></a>',
				esc_url( $upgrade_url ),
				esc_html__( 'Get Pro', 'wc-min-max-quantities' )
			);
		}

		return array_merge( $plugin_links, $links );
	}

	/**
	 * Add the plugin row meta links.
	 *
	 * @since 1.0.0
	 * @param array<int|string, string> $links Plugin row meta links.
	 * @param string                    $file  Plugin file path relative to the plugins directory.
	 * @return array<int|string, string>
	 */
	public function plugin_row_meta( array $links, string $file ): array {
		if ( $file !== $this->basename() ) {
			return $links;
		}

		$links['docs'] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( $this->docs_url ),
			esc_html__( 'Documentation', 'wc-min-max-quantities' )
		);

		$links['support'] = sprintf(
			'<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
			esc_url( $this->support_url ),
			esc_html__( 'Support', 'wc-min-max-quantities' )
		);

		return $links;
	}

	/**
	 * Whether Pro is active.
	 *
	 * @since 1.0.0
	 * @return bool True when Pro is active.
	 */
	public function is_pro_active(): bool {
		return $this->plugin_active( 'wc-min-max-quantities-pro' );
	}
}

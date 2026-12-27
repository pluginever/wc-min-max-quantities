<?php

namespace PluginEver\MinMaxQuantities\Admin;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the plugin admin.
 *
 * @since   1.1.4
 * @package PluginEver\MinMaxQuantities\Admin
 *
 * @extends Component<Plugin>
 */
class Admin extends Component {

	/**
	 * Child components.
	 *
	 * @since 2.3.2
	 * @var array<int, class-string>
	 */
	public array $components = array(
		Menu::class,
		Products::class,
		Categories::class,
	);

	/**
	 * Whether to load.
	 *
	 * @since 2.3.2
	 * @return bool
	 */
	public function autoload(): bool {
		return is_admin();
	}

	/**
	 * Register hooks.
	 *
	 * @since 2.3.2
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'add_notices' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_filter( 'debug_information', array( $this, 'debug_information' ) );
	}

	/**
	 * Ask the owner of Pro 1.x to update it, because its settings tabs no longer show.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function add_notices(): void {
		if ( ! $this->app->is_pro_active() || isset( $this->app->pro_limits ) ) {
			return;
		}

		$this->app->notices->add(
			array(
				'id'         => 'wcmmq_update_pro',
				'type'       => 'warning',
				'capability' => 'manage_options',
				'message'    => __( 'Update Min Max Quantities Pro to manage its settings from the new admin screen. Your existing limits will keep working.', 'wc-min-max-quantities' ),
				'actions'    => array(
					array(
						'label' => __( 'Update Pro', 'wc-min-max-quantities' ),
						'href'  => admin_url( 'plugins.php' ),
					),
				),
			)
		);
	}

	/**
	 * Register the admin assets.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function register_assets(): void {
		$this->app->scripts->register_script( 'wcmmq-admin', 'admin.js' );
		$this->app->scripts->register_style( 'wcmmq-admin', 'style-admin.css' );
	}

	/**
	 * Enqueue the admin assets on the plugin screens.
	 *
	 * @since 1.1.4
	 * @param string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_scripts( string $hook ): void {
		$screen  = get_current_screen();
		$screens = $this->app->get( Menu::class )->get_screen_ids();

		if ( ! in_array( $hook, $screens, true ) && ! in_array( $screen ? $screen->id : '', $screens, true ) ) {
			return;
		}

		$namespace = implode( '/', array_filter( array( $this->app->rest_prefix, $this->app->rest_version ) ) );

		/**
		 * Filters the REST paths preloaded for the admin screens.
		 *
		 * @since 3.0.0
		 * @param array<int, string|array<int, string>> $preload_paths REST paths, or path and method pairs.
		 */
		$preload_paths = $this->app->apply_filters( 'rest_api_preload_paths', array( "/{$namespace}/notices" ) );
		$preload_data  = array_reduce( $preload_paths, 'rest_preload_api_request', array() );

		wp_localize_script( 'wcmmq-admin', 'wcmmq_admin_vars', $this->get_admin_vars() );
		wp_enqueue_script( 'wcmmq-admin' );
		wp_enqueue_style( 'wcmmq-admin' );
		wp_add_inline_script(
			'wp-api-fetch',
			sprintf( 'wp.apiFetch.use( wp.apiFetch.createPreloadingMiddleware( %s ) );', wp_json_encode( $preload_data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) ),
			'after'
		);
	}

	/**
	 * Add the Min Max Quantities section to Site Health's Info tab.
	 *
	 * @since 3.0.0
	 * @param array<string, mixed> $info Site Health info sections.
	 * @return array<string, mixed> Site Health info sections.
	 */
	public function debug_information( array $info ): array {
		$info['wc-min-max-quantities'] = array(
			'label'  => 'Min Max Quantities',
			'fields' => array(
				'version'    => array(
					'label' => __( 'Version', 'wc-min-max-quantities' ),
					'value' => $this->app->version,
				),
				'db_version' => array(
					'label' => __( 'Database version', 'wc-min-max-quantities' ),
					'value' => $this->app->options->get_db_version(),
				),
				'pro'        => array(
					'label' => __( 'Pro', 'wc-min-max-quantities' ),
					'value' => $this->app->is_pro_active() ? __( 'Active', 'wc-min-max-quantities' ) : __( 'Not active', 'wc-min-max-quantities' ),
					'debug' => $this->app->is_pro_active(),
				),
			),
		);

		return $info;
	}

	/**
	 * Get the admin vars.
	 *
	 * @since 3.0.0
	 * @return array<string, mixed> Admin data.
	 */
	protected function get_admin_vars(): array {
		$namespace = implode( '/', array_filter( array( $this->app->rest_prefix, $this->app->rest_version ) ) );

		$data = array(
			'name'                 => $this->app->name,
			'slug'                 => Menu::SLUG,
			'version'              => $this->app->version,
			'rest'                 => array(
				'namespace' => $namespace,
			),
			'assetsUrl'            => $this->app->assets_url(),
			'isPro'                => $this->app->is_pro_active(),
			'canInstallAccounting' => current_user_can( 'install_plugins' ) && ! $this->app->plugin_exists( 'wp-ever-accounting' ),
			'upgradeUrl'           => (string) $this->app->upgrade_url,
			'docsUrl'              => (string) $this->app->docs_url,
		);

		/**
		 * Filters the localized admin data.
		 *
		 * @since 3.0.0
		 * @param array<string, mixed> $data Admin data.
		 */
		return $this->app->apply_filters( 'admin_vars', $data );
	}
}

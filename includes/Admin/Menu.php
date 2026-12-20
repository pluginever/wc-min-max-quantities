<?php

namespace PluginEver\MinMaxQuantities\Admin;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the admin menu.
 *
 * @since   2.3.2
 * @package PluginEver\MinMaxQuantities\Admin
 *
 * @extends Component<Plugin>
 */
class Menu extends Component {

	/**
	 * Parent menu slug.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	const PARENT = 'woocommerce';

	/**
	 * Plugin page slug.
	 *
	 * @since 3.0.0
	 * @var string
	 */
	const SLUG = 'wc-min-max-quantities';

	/**
	 * Registered screen IDs.
	 *
	 * @since 2.3.2
	 * @var array<int, string>
	 */
	protected array $screen_ids = array();

	/**
	 * Register hooks.
	 *
	 * @since 2.3.2
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 55 );
	}

	/**
	 * Register the admin menu.
	 *
	 * @since 2.3.2
	 * @return void
	 */
	public function register_menu(): void {
		/**
		 * Filters the admin pages configuration.
		 *
		 * @since 2.3.2
		 * @param array<int, array<string, mixed>> $pages Admin page configurations.
		 */
		$pages = $this->app->apply_filters(
			'admin_pages',
			array(
				array(
					'title'      => __( 'Min Max Quantities', 'wc-min-max-quantities' ),
					'slug'       => self::SLUG,
					'capability' => 'manage_woocommerce',
					'callback'   => array( $this, 'render' ),
				),
			)
		);

		foreach ( $pages as $page ) {
			$page = wp_parse_args(
				$page,
				array(
					'title'      => '',
					'slug'       => '',
					'capability' => 'manage_options',
					'position'   => null,
					'handle'     => null,
					'callback'   => '',
				)
			);

			if ( ! $page['title'] || ! $page['slug'] || ! is_callable( $page['callback'] ) ) {
				continue;
			}

			$hook = add_submenu_page(
				self::PARENT,
				$page['title'],
				$page['title'],
				$page['capability'],
				$page['slug'],
				$this->app->callback( $page['callback'] ),
				$page['position']
			);

			if ( ! $hook ) {
				continue;
			}

			$this->screen_ids[] = $hook;

			if ( is_callable( $page['handle'] ) ) {
				add_action( "load-{$hook}", $this->app->callback( $page['handle'] ) );
			}
		}
	}

	/**
	 * Render the mount node.
	 *
	 * @since 3.0.0
	 * @return void
	 */
	public function render(): void {
		?>
		<style>
			body { background-color: var(--b8-color-bg-page); }
			.wp-admin #wpcontent { padding-inline-start: 0; }
			#wpbody-content { padding-bottom: 0; }
			#wpbody-content > div:not(#wcmmq-app):not(#screen-meta) { display: none; }
			#wpfooter { display: none; }
			.a11y-speak-region { inset-inline-start: -1px; top: -1px; }
			#wpwrap { display: grid; grid-template-columns: minmax(0, 1fr); }
			#adminmenumain, #wpcontent { grid-area: 1 / 1; }
			#wpbody { box-sizing: border-box; }
			#wpbody, #wpbody-content, #wcmmq-app, #wcmmq-app .b8-app { height: 100%; }
			#wcmmq-app .b8-layout[data-root] { min-height: 100%; }
		</style>
		<div id="wcmmq-app" data-root="wcmmq-app"></div>
		<?php
	}

	/**
	 * Get the screen ids.
	 *
	 * @since 1.1.4
	 * @return array<int, string> Screen IDs.
	 */
	public function get_screen_ids(): array {
		/**
		 * Filters the plugin admin screen ids.
		 *
		 * @since 1.1.4
		 * @param array<int, string> $screen_ids Screen IDs.
		 */
		return $this->app->apply_filters( 'screen_ids', $this->screen_ids );
	}
}

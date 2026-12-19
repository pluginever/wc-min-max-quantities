<?php
/**
 * Handles the settings page.
 *
 * @since   1.1.4
 * @package PluginEver\MinMaxQuantities\Admin
 */

namespace PluginEver\MinMaxQuantities\Admin;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings.
 *
 * @since 1.1.4
 * @package PluginEver\MinMaxQuantities\Admin
 *
 * @extends Component<Plugin>
 */
class Settings extends Component {

	/**
	 * Register hooks.
	 *
	 * @since 2.3.2
	 * @return void
	 */
	public function register(): void {
		$this->app->on_filter( 'admin_pages', array( $this, 'register_page' ) );
	}

	/**
	 * Filter the admin pages.
	 *
	 * @since 2.3.2
	 * @param array<int, array<string, mixed>> $pages Admin page configurations.
	 * @return array<int, array<string, mixed>>
	 */
	public function register_page( array $pages ): array {
		$pages[] = array(
			'title'      => __( 'Min Max Quantities', 'wc-min-max-quantities' ),
			'slug'       => 'wc-min-max-quantities',
			'capability' => 'manage_options',
			'callback'   => array( $this, 'render' ),
			'position'   => 55,
		);

		return $pages;
	}

	/**
	 * Render the mount node.
	 *
	 * @since 1.1.4
	 * @return void
	 */
	public function render(): void {
		?>
		<style>
			body { background-color: var(--b8-color-bg-page); }
			body.wp-admin #wpcontent { padding-inline-start: 0; }
			#wpbody-content { padding-bottom: 0; }
			#wpbody-content > div:not(#wcmmq-admin):not(#screen-meta):not(.b8-notice) { display: none; }
			#wpbody-content > .b8-notice { margin: 16px; }
			#wpfooter { position: static; margin-inline-start: 0; }
			.a11y-speak-region { inset-inline-start: -1px; top: -1px; }
		</style>
		<div id="wcmmq-admin"></div>
		<?php
	}
}

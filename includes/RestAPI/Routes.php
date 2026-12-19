<?php

namespace PluginEver\MinMaxQuantities\RestAPI;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\B8\Services\Router;
use PluginEver\MinMaxQuantities\RestAPI\Controllers\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the REST routes.
 *
 * @since   2.5.0
 * @package PluginEver\MinMaxQuantities\RestAPI
 *
 * @extends Component<\PluginEver\MinMaxQuantities\Plugin>
 */
class Routes extends Component {

	/**
	 * Register hooks.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function register(): void {
		$this->app->on_action( 'register_routes', array( $this, 'register_routes' ) );
	}

	/**
	 * Register the REST routes.
	 *
	 * @since 2.5.0
	 * @param Router $router The router.
	 * @return void
	 */
	public function register_routes( Router $router ): void {
		$router->group(
			array( 'permission' => 'manage_woocommerce' ),
			static function ( Router $router ): void {
				$router->get( 'settings', array( Settings::class, 'get_items' ) );
				$router->post( 'settings', array( Settings::class, 'update_items' ) );
			}
		);
	}
}

<?php

namespace PluginEver\MinMaxQuantities\Integrations;

use PluginEver\MinMaxQuantities\B8\Component;
use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Handles the integrations.
 *
 * @since   2.5.0
 * @package PluginEver\MinMaxQuantities\Integrations
 *
 * @extends Component<Plugin>
 */
class Integrations extends Component {

	/**
	 * Integrations keyed by id.
	 *
	 * @since 2.5.0
	 * @var array<string, Integration>
	 */
	protected array $integrations = array();

	/**
	 * Register hooks.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_integrations' ), 0 );
	}

	/**
	 * Register the integrations.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function register_integrations(): void {
		/**
		 * Filters the registered integration classes.
		 *
		 * @since 2.5.0
		 *
		 * @param array<int, class-string<Integration>> $integrations Fully-qualified Integration subclass names.
		 */
		$classes = $this->app->apply_filters( 'integrations', array() );

		foreach ( (array) $classes as $class ) {
			if ( ! is_string( $class ) || ! is_subclass_of( $class, Integration::class ) ) {
				continue;
			}

			$integration = new $class( $this->app );

			if ( '' === $integration->id ) {
				continue;
			}

			$this->integrations[ $integration->id ] = $integration;

			if ( $integration->is_available() && $integration->is_enabled() ) {
				$integration->register();
			}
		}
	}

	/**
	 * Get the integrations.
	 *
	 * @since 2.5.0
	 * @return array<string, Integration> Integrations keyed by id.
	 */
	public function get_integrations(): array {
		return $this->integrations;
	}

	/**
	 * Get an integration.
	 *
	 * @since 2.5.0
	 * @param string $id Integration id.
	 * @return Integration|null Integration, or null when not registered.
	 */
	public function get_integration( string $id ): ?Integration {
		return $this->integrations[ $id ] ?? null;
	}
}

<?php

namespace PluginEver\MinMaxQuantities\Integrations;

use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Base integration with another plugin.
 *
 * @since   2.5.0
 * @package PluginEver\MinMaxQuantities\Integrations
 */
abstract class Integration {

	/**
	 * Plugin instance.
	 *
	 * @since 2.5.0
	 * @var Plugin
	 */
	protected Plugin $app;

	/**
	 * Integration id.
	 *
	 * @since 2.5.0
	 * @var string
	 */
	public string $id = '';

	/**
	 * Class, function or constant names that must exist for the integration to be available.
	 *
	 * @since 2.5.0
	 * @var array<int, string>
	 */
	public array $requires = array();

	/**
	 * Whether the integration takes effect until the user switches it.
	 *
	 * @since 2.5.0
	 * @var bool
	 */
	public bool $enabled = false;

	/**
	 * Constructor.
	 *
	 * @since 2.5.0
	 * @param Plugin $app Plugin instance.
	 */
	public function __construct( Plugin $app ) {
		$this->app = $app;
	}

	/**
	 * Register hooks.
	 *
	 * @since 2.5.0
	 * @return void
	 */
	public function register(): void {}

	/**
	 * Whether the integration takes effect.
	 *
	 * @since 2.5.0
	 * @return bool
	 */
	public function is_enabled(): bool {
		return 'yes' === $this->get_option( 'enabled', $this->enabled ? 'yes' : 'no' );
	}

	/**
	 * Whether the integration is available on this site.
	 *
	 * @since 2.5.0
	 * @return bool
	 */
	public function is_available(): bool {
		foreach ( $this->requires as $name ) {
			if ( ! class_exists( $name ) && ! function_exists( $name ) && ! defined( $name ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Get the settings fields.
	 *
	 * @since 2.5.0
	 * @return array<string, array<string, mixed>> Fields keyed by setting key.
	 */
	public function get_settings_fields(): array {
		return array();
	}

	/**
	 * Get a setting.
	 *
	 * @since 2.5.0
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Value when the setting is unset and its field has no default.
	 * @return mixed
	 */
	public function get_option( string $key, $fallback = '' ) {
		$settings = (array) $this->app->options->get( "{$this->id}_settings", array() );

		if ( isset( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}

		return $this->get_settings_fields()[ $key ]['default'] ?? $fallback;
	}

	/**
	 * Update a setting.
	 *
	 * @since 2.5.0
	 * @param string $key   Setting key.
	 * @param mixed  $value Value to save.
	 * @return bool Whether the value changed.
	 */
	public function update_option( string $key, $value ): bool {
		$settings         = (array) $this->app->options->get( "{$this->id}_settings", array() );
		$settings[ $key ] = $value;

		return (bool) $this->app->options->update( "{$this->id}_settings", $settings );
	}
}

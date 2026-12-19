<?php

namespace PluginEver\MinMaxQuantities\RestAPI\Controllers;

use PluginEver\MinMaxQuantities\B8\Controller;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Settings REST controller.
 *
 * @since   2.5.0
 * @package PluginEver\MinMaxQuantities\RestAPI\Controllers
 *
 * @extends Controller<\PluginEver\MinMaxQuantities\Plugin>
 */
class Settings extends Controller {

	/**
	 * Get the settings.
	 *
	 * @since 2.5.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Groups, fields and values.
	 */
	public function get_items( $request ): WP_REST_Response {
		$settings = $this->app->settings;

		return rest_ensure_response(
			array(
				'groups' => (object) $settings->get_groups(),
				'fields' => (object) $settings->get_fields(),
				'values' => (object) $settings->get_values(),
			)
		);
	}

	/**
	 * Save the settings.
	 *
	 * @since 2.5.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error The settings as they now stand, or the fields that were refused.
	 */
	public function update_items( WP_REST_Request $request ) {
		$fields = $this->app->settings->get_fields();
		$values = array_intersect_key( (array) $request->get_json_params(), $fields );
		$errors = array();

		foreach ( $values as $name => $value ) {
			if ( 'number' === ( $fields[ $name ]['type'] ?? '' ) && '' !== $value && ( ! is_numeric( $value ) || $value < 0 ) ) {
				// translators: %s: the field label.
				$errors[ $name ] = sprintf( __( '%s must be 0 or more.', 'wc-min-max-quantities' ), $fields[ $name ]['label'] ?? $name );
			}
		}

		if ( $errors ) {
			return new WP_Error(
				'rest_invalid_param',
				__( 'Some settings are not valid.', 'wc-min-max-quantities' ),
				array(
					'status' => 400,
					'params' => $errors,
				)
			);
		}

		$this->app->settings->save_values( $values );

		return $this->get_items( $request );
	}
}

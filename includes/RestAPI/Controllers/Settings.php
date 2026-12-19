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
			if ( 'number' === ( $fields[ $name ]['type'] ?? '' ) && null !== $value && '' !== $value && ( ! is_numeric( $value ) || $value < 0 ) ) {
				// translators: %s: the field label.
				$errors[ $name ] = sprintf( __( '%s must be 0 or more.', 'wc-min-max-quantities' ), $fields[ $name ]['label'] ?? $name );
			}
		}

		$errors += $this->get_limit_errors( $fields, array_diff_key( $values, $errors ) );

		if ( $errors ) {
			return new WP_Error(
				'rest_invalid_param',
				implode( ' ', $errors ),
				array(
					'status' => 400,
					'params' => $errors,
				)
			);
		}

		$this->app->settings->save_values( $values );

		return $this->get_items( $request );
	}

	/**
	 * Get the errors of changed limits that contradict each other.
	 *
	 * @since 2.5.0
	 * @param array<string, array<string, mixed>> $fields Declared fields keyed by name.
	 * @param array<string, mixed>                $values Submitted values keyed by name.
	 * @return array<string, string> Messages keyed by field name.
	 */
	protected function get_limit_errors( array $fields, array $values ): array {
		$stored  = array_map( 'floatval', array_intersect_key( $this->app->settings->get_values(), $fields ) );
		$limits  = array_merge( $stored, array_map( 'floatval', $values ) );
		$changed = array_diff_assoc( $limits, $stored );
		$errors  = array();

		foreach ( array( 'qty', 'cart_qty', 'cart_total' ) as $limit ) {
			$minimum = "min_{$limit}";
			$maximum = "max_{$limit}";

			if ( array_intersect_key( $changed, array_flip( array( $minimum, $maximum ) ) ) && $limits[ $maximum ] > 0 && $limits[ $maximum ] < $limits[ $minimum ] ) {
				// translators: 1: the maximum field's label, 2: the minimum field's label.
				$errors[ $maximum ] = sprintf( __( '%1$s cannot be lower than %2$s.', 'wc-min-max-quantities' ), $fields[ $maximum ]['label'], $fields[ $minimum ]['label'] );
			}
		}

		foreach ( array( 'min_qty', 'max_qty' ) as $name ) {
			if ( ! isset( $errors[ $name ] ) && array_intersect_key( $changed, array_flip( array( $name, 'step' ) ) ) && $limits['step'] > 0 && fmod( $limits[ $name ], $limits['step'] ) > 0 ) {
				// translators: 1: the quantity field's label, 2: the step field's label.
				$errors[ $name ] = sprintf( __( '%1$s must be a multiple of %2$s.', 'wc-min-max-quantities' ), $fields[ $name ]['label'], $fields['step']['label'] );
			}
		}

		return $errors;
	}
}

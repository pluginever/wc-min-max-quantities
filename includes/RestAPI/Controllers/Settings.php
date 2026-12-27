<?php

namespace PluginEver\MinMaxQuantities\RestAPI\Controllers;

use PluginEver\MinMaxQuantities\B8\Controller;
use PluginEver\MinMaxQuantities\Plugin;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Settings REST controller.
 *
 * @since   3.0.0
 * @package PluginEver\MinMaxQuantities\RestAPI\Controllers
 *
 * @extends Controller<Plugin>
 */
class Settings extends Controller {

	/**
	 * Field keys the browser never sees.
	 *
	 * @since 3.0.0
	 * @var array<int, string>
	 */
	private const PRIVATE_KEYS = array( 'show_in_rest', 'capability' );

	/**
	 * Get the settings.
	 *
	 * @since 3.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response Groups, fields and values.
	 */
	public function get_items( $request ): WP_REST_Response {
		$settings = $this->app->settings;
		$stored   = $settings->get_values();
		$private  = array_flip( self::PRIVATE_KEYS );
		$groups   = array();
		$fields   = array();
		$values   = array();

		foreach ( array_filter( $settings->get_groups(), array( $this, 'is_available' ) ) as $name => $group ) {
			$groups[ $name ] = array_diff_key( $group, $private );
		}

		foreach ( $this->get_settings() as $name => $field ) {
			$fields[ $name ] = array_diff_key( $field, $private );

			if ( array_key_exists( $name, $stored ) ) {
				$values[ $name ] = $stored[ $name ];
			}
		}

		return rest_ensure_response(
			array(
				'groups' => (object) $groups,
				'fields' => (object) $fields,
				'values' => (object) $values,
			)
		);
	}

	/**
	 * Save the settings.
	 *
	 * @since 3.0.0
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error The settings as they now stand, or the fields that were refused.
	 */
	public function update_items( WP_REST_Request $request ) {
		$fields = $this->get_settings();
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
	 * Get the settings fields the current user may change.
	 *
	 * @since 3.0.0
	 * @return array<string, array<string, mixed>> Fields keyed by name.
	 */
	protected function get_settings(): array {
		return array_filter( $this->app->settings->get_fields(), array( $this, 'is_available' ) );
	}

	/**
	 * Whether the current user may reach a settings group or field.
	 *
	 * @since 3.0.0
	 * @param array<string, mixed> $item Group or field.
	 * @return bool True when the user may reach it.
	 */
	protected function is_available( array $item ): bool {
		if ( false === ( $item['show_in_rest'] ?? true ) ) {
			return false;
		}

		return empty( $item['capability'] ) || current_user_can( $item['capability'] );
	}

	/**
	 * Get the errors of changed limits no order could meet.
	 *
	 * @since 3.0.0
	 * @param array<string, array<string, mixed>> $fields Fields keyed by name.
	 * @param array<string, mixed>                $values Submitted values keyed by name.
	 * @return array<string, string> Messages keyed by field name.
	 */
	protected function get_limit_errors( array $fields, array $values ): array {
		$stored  = array_map( 'floatval', array_intersect_key( $this->app->settings->get_values(), $fields ) );
		$limits  = array_merge( $stored, array_map( 'floatval', $values ) );
		$changed = array_diff_assoc( $limits, $stored );
		$errors  = array();

		foreach ( array( 'qty', 'total', 'cart_qty', 'cart_total' ) as $limit ) {
			$minimum = "min_{$limit}";
			$maximum = "max_{$limit}";

			if ( array_intersect_key( $changed, array_flip( array( $minimum, $maximum ) ) ) && $limits[ $maximum ] > 0 && $limits[ $maximum ] < $limits[ $minimum ] ) {
				// translators: 1: the maximum field's label, 2: the minimum field's label.
				$errors[ $maximum ] = sprintf( __( '%1$s cannot be lower than %2$s.', 'wc-min-max-quantities' ), $fields[ $maximum ]['label'], $fields[ $minimum ]['label'] );
			}
		}

		foreach ( array( 'min_qty', 'max_qty' ) as $name ) {
			if ( isset( $errors[ $name ] ) || ! array_intersect_key( $changed, array_flip( array( $name, 'step' ) ) ) ) {
				continue;
			}

			// A minimum below the step is met by the first step.
			$is_met = 'min_qty' === $name && $limits[ $name ] < $limits['step'];

			if ( ! $is_met && ! $this->app->limits->is_multiple_of( $limits[ $name ], $limits['step'] ) ) {
				// translators: 1: the quantity field's label, 2: the step field's label.
				$errors[ $name ] = sprintf( __( '%1$s must be a multiple of %2$s.', 'wc-min-max-quantities' ), $fields[ $name ]['label'], $fields['step']['label'] );
			}
		}

		return $errors;
	}
}

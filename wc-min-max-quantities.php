<?php
/**
 * Plugin Name:          Min Max Quantities
 * Plugin URI:           https://pluginever.com/woocommerce-min-max-quantities-pro/
 * Description:          The plugin allows you to Set minimum and maximum allowable product quantities and price per product and order.
 * Version:              2.4.4
 * Requires at least:    6.4
 * Tested up to:         7.1
 * Requires PHP:         7.4
 * Author:               PluginEver
 * Author URI:           https://pluginever.com/
 * License:              GPL v2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wc-min-max-quantities
 * Domain Path:          /languages
 * WC requires at least: 8.9
 * WC tested up to:      11.2
 * Requires Plugins:     woocommerce
 * Upgrade URL:          https://pluginever.com/plugins/woocommerce-min-max-quantities-pro/
 * Docs URL:             https://pluginever.com/docs/min-max-quantities-for-woocommerce/
 * Support URL:          https://pluginever.com/support/
 * Review URL:           https://wordpress.org/support/plugin/wc-min-max-quantities/reviews/#new-post
 *
 * @package              PluginEver\MinMaxQuantities
 * @author               PluginEver <support@pluginever.com>
 * @copyright            2026 ByteEver
 * @license              GPL-2.0-or-later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

use PluginEver\MinMaxQuantities\Plugin;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/Deprecated/functions.php';

Plugin::create(
	__FILE__,
	array(
		'base_prefix'  => 'wcmmq',
		'hook_prefix'  => 'wc_min_max_quantities',
		'rest_version' => 'v1',
		'settings_url' => admin_url( 'admin.php?page=wc-min-max-quantities' ),
	)
);

/**
 * Main instance of the plugin.
 *
 * @since  1.0.0
 * @return Plugin
 */
function wc_min_max_quantities(): Plugin {
	return Plugin::instance();
}

// Releases before the rebuild kept the version under the hook prefix.
if ( ! wc_min_max_quantities()->options->has( 'db_version' ) ) {
	$wcmmq_legacy_version = get_option( 'wc_min_max_quantities_version' );

	if ( $wcmmq_legacy_version ) {
		wc_min_max_quantities()->options->update_db_version( $wcmmq_legacy_version );
	}
}

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

wc_min_max_quantities()->bootstrap();

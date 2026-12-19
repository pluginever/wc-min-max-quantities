/**
 * External dependencies
 */
import { redirect } from '@byteever/router';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

export const routes = [
	{
		id: 'root',
		path: '/',
		beforeLoad: () => {
			throw redirect( { to: '/settings', replace: true } );
		},
	},
	{
		id: 'settings',
		title: __( 'Settings', 'wc-min-max-quantities' ),
		path: '/settings',
		lazy: () => import( './settings' ),
	},
];

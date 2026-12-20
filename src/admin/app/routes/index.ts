/**
 * External dependencies
 */
import { redirect } from '@byteever/router';

/**
 * WordPress dependencies
 */
import { resolveSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app } from '../app';

export const routes = [
	{
		id: 'home',
		path: '/',
		position: 9,
		beforeLoad: () => {
			throw redirect( { to: '/settings', replace: true } );
		},
	},
	{
		id: 'settings',
		title: __( 'Settings', 'wc-min-max-quantities' ),
		path: '/settings',
		position: 9030,
		lazy: () => import( './settings' ),
	},
	{
		id: 'settings.index',
		parent: 'settings',
		path: '/',
		position: 5,
		beforeLoad: async () => {
			const groups = await resolveSelect(
				app.data.store
			).getSettingGroups();

			if ( groups.length ) {
				throw redirect( {
					to: `/settings/${ groups[ 0 ]?.id }`,
					replace: true,
				} );
			}
		},
	},
	{
		id: 'settings.group',
		parent: 'settings',
		path: '$group',
		position: 10,
		lazy: () => import( './settings/group' ),
	},
	{
		id: 'settings.accounting',
		parent: 'settings',
		title: __( 'Accounting', 'wc-min-max-quantities' ),
		path: 'accounting',
		position: 150,
		lazy: () => import( './settings/accounting' ),
	},
];

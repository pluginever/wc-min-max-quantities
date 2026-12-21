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
			throw redirect( { to: '/rules', replace: true } );
		},
	},
	{
		id: 'rules',
		title: __( 'Rules', 'wc-min-max-quantities' ),
		path: '/rules',
		position: 10,
		lazy: () => import( './rules' ),
	},
	{
		id: 'rules.edit',
		title: __( 'Rules', 'wc-min-max-quantities' ),
		path: '/rules/$rule',
		position: 11,
		lazy: () => import( './rules/edit' ),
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
		id: 'settings.messages',
		parent: 'settings',
		title: __( 'Messages', 'wc-min-max-quantities' ),
		path: 'messages',
		position: 7,
		lazy: () => import( './settings/messages' ),
	},
	{
		id: 'settings.group',
		parent: 'settings',
		path: '$group',
		position: 10,
		lazy: () => import( './settings/group' ),
	},
	{
		id: 'accounting',
		title: __( 'Accounting', 'wc-min-max-quantities' ),
		path: '/accounting',
		position: 9040,
		lazy: () => import( './accounting' ),
	},
	{
		id: 'upgrade',
		title: __( 'Upgrade to Pro', 'wc-min-max-quantities' ),
		path: '/upgrade',
		position: 9050,
		lazy: () => import( './upgrade' ),
	},
];
